// Three.js stage for the landing page demo: one floating device that reshapes
// between laptop and phone (state.m: 0 = laptop, 1 = phone).
//
// The real HTML screen sits UNDER the WebGL canvas (CSS3DRenderer, same camera).
// A "hole" mesh writes transparent pixels so the HTML shows through, and anything
// drawn after it (glass sheen, particles) lands on top of the UI.
// World units = CSS pixels, so the HTML keeps its real size.
import * as THREE from 'three';
import { CSS3DObject, CSS3DRenderer } from 'three/addons/renderers/CSS3DRenderer.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

const FOV = 26;
const DEPTH = 14;
const lerp = (a, b, t) => a + (b - a) * t;

// Resting camera per device. Slightly off-axis, so the device reads as a 3D
// object even on touch screens, where nothing ever tilts it.
const REST = { laptop: [-130, 50, 1780], phone: [-120, 40, 1880] };
const LAPTOP_ASPECT = 1.45; // narrowest stage the laptop camera fits without pulling back
// How far the device turns toward the cursor, at the stage edge (radians)
const TILT = { y: 0.3, x: 0.18 };

function roundedRect(w, h, r) {
    const x = -w / 2;
    const y = -h / 2;
    const shape = new THREE.Shape();
    shape.moveTo(x + r, y);
    shape.lineTo(x + w - r, y);
    shape.quadraticCurveTo(x + w, y, x + w, y + r);
    shape.lineTo(x + w, y + h - r);
    shape.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
    shape.lineTo(x + r, y + h);
    shape.quadraticCurveTo(x, y + h, x, y + h - r);
    shape.lineTo(x, y + r);
    shape.quadraticCurveTo(x, y, x + r, y);
    return shape;
}

// Small textures drawn in code: nothing to download
function canvasTexture(size, draw) {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = size;
    draw(canvas.getContext('2d'), size);
    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    return texture;
}

function radialTexture(color) {
    return canvasTexture(256, (ctx, s) => {
        const g = ctx.createRadialGradient(s / 2, s / 2, 0, s / 2, s / 2, s / 2);
        g.addColorStop(0, color);
        g.addColorStop(1, 'rgba(0,0,0,0)');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, s, s);
    });
}

// Only the blur of a rectangle: the shape itself is drawn off-canvas, its shadow
// offset back into the middle half of the texture (no hard edge ever shows)
function shadowTexture() {
    return canvasTexture(256, (ctx, s) => {
        ctx.shadowColor = 'rgba(15,42,29,1)';
        ctx.shadowBlur = 12;
        ctx.shadowOffsetX = s * 2;
        ctx.fillStyle = '#000';
        ctx.fillRect(s / 4 - s * 2, s / 4, s / 2, s / 2);
    });
}

function sheenTexture() {
    return canvasTexture(256, (ctx, s) => {
        const g = ctx.createLinearGradient(0, 0, s, s);
        g.addColorStop(0.2, 'rgba(255,255,255,0)');
        g.addColorStop(0.42, 'rgba(255,255,255,1)');
        g.addColorStop(0.55, 'rgba(255,255,255,0.15)');
        g.addColorStop(0.62, 'rgba(255,255,255,0.7)');
        g.addColorStop(0.75, 'rgba(255,255,255,0)');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, s, s);
    });
}

function starTexture() {
    return canvasTexture(64, (ctx, s) => {
        ctx.fillStyle = '#fff';
        ctx.translate(s / 2, s / 2);
        ctx.beginPath();
        for (let i = 0; i < 10; i++) {
            const r = i % 2 ? s * 0.2 : s * 0.46;
            const a = (i * Math.PI) / 5 - Math.PI / 2;
            ctx.lineTo(Math.cos(a) * r, Math.sin(a) * r);
        }
        ctx.fill();
    });
}

// A burst of points that is a pure function of progress (0–1), so it stays
// correct when the timeline is scrubbed in either direction
function createBurst({ count, size, color, texture, spread, fall, blending = THREE.AdditiveBlending }) {
    const positions = new Float32Array(count * 3);
    const seeds = Array.from({ length: count }, () => ({
        angle: Math.random() * Math.PI * 2,
        reach: 0.35 + Math.random() * 0.65,
        z: 40 + Math.random() * 180,
        lag: Math.random() * 0.25,
    }));
    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    const points = new THREE.Points(geometry, new THREE.PointsMaterial({
        size, color, map: texture, transparent: true, depthWrite: false, depthTest: false, blending,
    }));
    points.frustumCulled = false;
    points.visible = false;

    points.userData.update = (progress, originY) => {
        points.visible = progress > 0 && progress < 1;
        if (!points.visible) return;
        seeds.forEach((s, i) => {
            const t = Math.max(0, (progress - s.lag) / (1 - s.lag));
            const out = 1 - (1 - t) ** 3;
            positions[i * 3] = Math.cos(s.angle) * spread * s.reach * out;
            positions[i * 3 + 1] = originY + Math.sin(s.angle) * spread * 0.6 * s.reach * out - fall * t * t;
            positions[i * 3 + 2] = s.z * out;
        });
        geometry.attributes.position.needsUpdate = true;
        points.material.opacity = Math.sin(Math.PI * Math.min(1, progress * 1.05));
    };
    return points;
}

export function createStage(stageEl, screen, state, { size, onTooSlow } = {}) {
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(FOV, 1, 10, 8000);

    const gl = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    gl.setClearColor(0x000000, 0);
    gl.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));

    const css = new CSS3DRenderer();
    for (const [el, z] of [[css.domElement, 0], [gl.domElement, 1]]) {
        Object.assign(el.style, { position: 'absolute', inset: '0', zIndex: String(z), pointerEvents: 'none' });
        stageEl.appendChild(el);
    }

    // Reflections on the frame edges; this is what reads as a real object
    const pmrem = new THREE.PMREMGenerator(gl);
    const environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environment = environment;
    scene.environmentIntensity = 0.9;
    pmrem.dispose();

    const key = new THREE.DirectionalLight(0xffffff, 1.4);
    key.position.set(500, 900, 1200);
    const rim = new THREE.DirectionalLight(0x8fd3ac, 2.2);
    rim.position.set(-900, 300, -400);
    scene.add(key, rim);

    const device = new THREE.Group();
    scene.add(device);

    // Soft shadow on the page behind the device: this is what lifts it off the
    // light hero. Child of the device, so it stays behind it while tilting.
    const shadow = new THREE.Mesh(
        new THREE.PlaneGeometry(1, 1),
        new THREE.MeshBasicMaterial({ map: shadowTexture(), transparent: true, opacity: 0.34, depthWrite: false }),
    );
    shadow.position.set(0, -20, -DEPTH - 12);
    device.add(shadow);

    const frameMaterial = new THREE.MeshStandardMaterial({ color: 0x2a302d, metalness: 0.9, roughness: 0.28 });
    const bezelMaterial = new THREE.MeshBasicMaterial({ color: 0x08090a });
    // Writes alpha 0, so the HTML layer underneath shows through
    const holeMaterial = new THREE.MeshBasicMaterial({ color: 0x000000, opacity: 0, blending: THREE.NoBlending });

    const body = new THREE.Mesh(new THREE.BufferGeometry(), frameMaterial);
    const bezel = new THREE.Mesh(new THREE.BufferGeometry(), bezelMaterial);
    const hole = new THREE.Mesh(new THREE.BufferGeometry(), holeMaterial);
    bezel.position.z = 0.3;
    hole.position.z = 0.8;
    device.add(body, bezel, hole);

    const screenObject = new CSS3DObject(screen);
    screen.style.pointerEvents = 'none';
    screenObject.position.z = 0.8;
    device.add(screenObject);

    // Glass: a soft highlight that slides across the screen as the camera moves
    const sheenTex = sheenTexture();
    sheenTex.wrapS = sheenTex.wrapT = THREE.MirroredRepeatWrapping;
    const sheen = new THREE.Mesh(
        new THREE.PlaneGeometry(1, 1),
        new THREE.MeshBasicMaterial({ map: sheenTex, transparent: true, opacity: 0.055, depthWrite: false, blending: THREE.AdditiveBlending }),
    );
    sheen.position.z = 1.2;
    device.add(sheen);

    // Phone camera cut-out: fades in only as the device becomes a phone
    const island = new THREE.Mesh(
        new THREE.ShapeGeometry(roundedRect(92, 22, 11), 8),
        new THREE.MeshBasicMaterial({ color: 0x050606, transparent: true }),
    );
    island.position.z = 1.6;
    device.add(island);

    const sparkles = createBurst({ count: 34, size: 40, color: 0x3d8b62, texture: radialTexture('rgba(255,255,255,1)'), spread: 620, fall: 0, blending: THREE.NormalBlending });
    const stars = createBurst({ count: 22, size: 95, color: 0xfbbf24, texture: starTexture(), spread: 560, fall: 240, blending: THREE.NormalBlending });
    device.add(sparkles, stars);

    // Rebuilt only while reshaping (cheap: a few hundred vertices)
    let builtM = -1;
    function buildDevice(m) {
        if (m === builtM) return;
        builtM = m;
        const [w, h] = size(m);
        const r = lerp(12, 36, m);
        const b = lerp(12, 10, m);

        body.geometry.dispose();
        body.geometry = new THREE.ExtrudeGeometry(roundedRect(w + b * 2, h + b * 2, r + b), {
            depth: DEPTH, bevelEnabled: true, bevelThickness: 2, bevelSize: 2, bevelSegments: 3, curveSegments: 10,
        });
        body.position.z = -DEPTH - 2;

        bezel.geometry.dispose();
        bezel.geometry = new THREE.ShapeGeometry(roundedRect(w + b * 2 - 1, h + b * 2 - 1, r + b - 1), 10);

        hole.geometry.dispose();
        hole.geometry = new THREE.ShapeGeometry(roundedRect(w - 1, h - 1, r), 10);

        sheen.scale.set(w, h, 1);
        island.position.y = h / 2 - 15;
        island.material.opacity = Math.max(0, (m - 0.7) / 0.3);
        island.visible = island.material.opacity > 0;

        shadow.scale.set((w + b * 2) * 2, (h + b * 2) * 2, 1);
    }

    let aspect = 1;
    let dirty = true;
    function resize() {
        const { clientWidth: w, clientHeight: h } = stageEl;
        if (!w || !h) return;
        aspect = w / h;
        camera.aspect = aspect;
        camera.updateProjectionMatrix();
        gl.setSize(w, h);
        css.setSize(w, h);
        dirty = true;
    }
    const resizeObserver = new ResizeObserver(resize);
    resizeObserver.observe(stageEl);
    resize();

    // The device moves ONLY in response to the cursor: it turns toward it while
    // it is over the stage and eases back when it leaves. Touch never tilts it.
    const pointer = { x: 0, y: 0, tx: 0, ty: 0 };
    function onPointerMove(e) {
        if (e.pointerType !== 'mouse') return;
        const r = stageEl.getBoundingClientRect();
        const inside = e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
        pointer.tx = inside ? (e.clientX - r.left) / r.width - 0.5 : 0;
        pointer.ty = inside ? (e.clientY - r.top) / r.height - 0.5 : 0;
    }
    function onPointerGone() {
        pointer.tx = 0;
        pointer.ty = 0;
    }
    window.addEventListener('pointermove', onPointerMove, { passive: true });
    document.documentElement.addEventListener('pointerleave', onPointerGone);

    const position = new THREE.Vector3();
    const phoneTarget = new THREE.Vector3();
    const laptopRest = new THREE.Vector3(...REST.laptop);
    const phoneRest = new THREE.Vector3(...REST.phone);
    const PHONE_PULLBACK = 1.09; // wide stages: clear of the hero buttons above and the switch below

    function updatePose(dt) {
        // Time-based easing, so it feels the same at any frame rate
        const k = 1 - Math.exp(-dt * 0.006);
        pointer.x += (pointer.tx - pointer.x) * k;
        pointer.y += (pointer.ty - pointer.y) * k;

        phoneTarget.copy(phoneRest).multiplyScalar(aspect > 1 ? PHONE_PULLBACK : 1);
        position.copy(laptopRest).multiplyScalar(Math.max(1, LAPTOP_ASPECT / aspect)).lerp(phoneTarget, state.m);
        camera.position.copy(position);
        camera.lookAt(0, 0, 0);

        device.rotation.y = pointer.x * TILT.y;
        device.rotation.x = pointer.y * TILT.x;

        // The glass highlight slides as the device turns
        sheenTex.offset.set(pointer.x * 0.5, pointer.y * 0.35);
    }

    // Frame loop runs only while the section is on screen, and draws only when
    // something 3D changed: the story itself is plain HTML, so a still device
    // costs almost nothing on cheap phones.
    // Watchdog: slow devices get the flat version instead of a stuttering one.
    let rafId = 0;
    let last = 0;
    let frames = 0;
    let slowTime = 0;
    let disposed = false;
    let burstWasActive = false;
    const active = (p) => p > 0 && p < 1;
    function frame(time) {
        if (disposed) return; // a late frame would move the screen back into 3D
        rafId = requestAnimationFrame(frame);

        const burstActive = active(state.sparkle) || active(state.stars);
        const moving = Math.abs(pointer.tx - pointer.x) > 0.0005 || Math.abs(pointer.ty - pointer.y) > 0.0005;
        if (!dirty && !moving && !burstActive && !burstWasActive && state.m === builtM) {
            last = 0;
            return;
        }
        dirty = false;
        burstWasActive = burstActive;

        const dt = last ? Math.min(time - last, 100) : 16;
        if (last && onTooSlow && time - last < 500) { // skip gaps from tab switches
            frames++;
            slowTime += time - last;
            if (frames === 90) {
                if (slowTime / frames > 45) {
                    onTooSlow(); // disposes this stage: nothing left to draw
                    return;
                }
                frames = 0;
                slowTime = 0;
            }
        }
        last = time;
        buildDevice(state.m);
        updatePose(dt);
        sparkles.userData.update(state.sparkle, 0);
        stars.userData.update(state.stars, -size(state.m)[1] * 0.12);
        gl.render(scene, camera);
        css.render(scene, camera);
    }

    return {
        setActive(running) {
            cancelAnimationFrame(rafId);
            rafId = 0;
            last = 0;
            dirty = true;
            if (running) rafId = requestAnimationFrame(frame);
        },
        dispose() {
            disposed = true;
            cancelAnimationFrame(rafId);
            resizeObserver.disconnect();
            window.removeEventListener('pointermove', onPointerMove);
            document.documentElement.removeEventListener('pointerleave', onPointerGone);
            // Hand the HTML screen back before removing its 3D wrapper
            stageEl.appendChild(screen);
            screen.style.transform = '';
            scene.traverse((o) => {
                o.geometry?.dispose();
                o.material?.map?.dispose();
                o.material?.dispose();
            });
            environment.dispose();
            gl.dispose();
            gl.domElement.remove();
            css.domElement.remove();
        },
    };
}
