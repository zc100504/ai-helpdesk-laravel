{{-- Shared by auth/forgot-password + auth/reset-password; mirrors auth/login styles --}}
<style>
    .split-left { animation: slideInLeft 0.5s ease forwards; }
    .split-right { animation: slideInRight 0.5s ease forwards; position: relative; }
    .split-left.batik-pattern::before { animation: batikmove 8s linear infinite; }

    .split-right .lang-toggle { position: absolute; top: 20px; right: 20px; z-index: 2; }
    .split-right .lang-btn { color: var(--text-secondary); }
    .split-right .lang-btn.active { background: var(--forest); color: #fff; }

    .split-left h2 { font-family: var(--font-display); font-size: 26px; font-weight: 700; margin-bottom: 10px; text-align: center; position: relative; z-index: 1; }
    .split-left > p { font-size: 14px; color: rgba(255,255,255,0.7); text-align: center; max-width: 340px; line-height: 1.6; position: relative; z-index: 1; }

    .auth-card { width: 100%; max-width: 380px; }
    .auth-card h1 { font-family: var(--font-display); font-size: 26px; font-weight: 700; color: var(--text-primary); margin-bottom: 6px; }
    .auth-card .sub { font-size: 13.5px; color: var(--text-muted); margin-bottom: 26px; line-height: 1.5; overflow-wrap: anywhere; }

    .form-group { margin-bottom: 18px; }
    .form-label { display: block; font-size: 13px; font-weight: 600; color: var(--text-primary); margin-bottom: 6px; }
    .form-input {
        width: 100%; height: 48px; font-family: var(--font-body); font-size: 16px; color: var(--text-primary);
        background: #fff; border: 1.5px solid var(--cream-border); border-radius: var(--radius-md); padding: 0 15px;
        outline: none; transition: var(--transition-fast);
    }
    .form-input:focus { border-color: var(--forest); box-shadow: 0 0 0 3px rgba(26,71,49,0.12); }
    .form-input.has-error { border-color: var(--danger); }
    .alert-error { background: var(--danger-bg); border: 1px solid #FCA5A5; color: #991B1B; border-radius: var(--radius-md); padding: 12px 14px; font-size: 13px; margin-bottom: 18px; }
    .alert-success { background: var(--success-bg); border: 1px solid #86EFAC; color: #166534; border-radius: var(--radius-md); padding: 12px 14px; font-size: 13px; margin-bottom: 18px; }

    .submit-btn {
        width: 100%; height: 48px; background: var(--forest); color: #fff; border: none; border-radius: var(--radius-lg);
        font-family: var(--font-body); font-size: 15px; font-weight: 700; letter-spacing: 0.3px;
        cursor: pointer; transition: var(--transition-fast); margin-top: 4px;
    }
    .submit-btn:hover { background: var(--forest-deep); transform: translateY(-1px); box-shadow: var(--shadow-lg); }
    .submit-btn:active { transform: translateY(0); }

    .dev-reset-box { background: var(--gold-pale); border: 1px dashed var(--gold); border-radius: var(--radius-md); padding: 14px; margin-bottom: 22px; }
    .reset-link-btn { display: flex; align-items: center; justify-content: center; text-decoration: none; margin-top: 0; }
    .dev-note { font-size: 12px; color: var(--text-muted); margin-top: 10px; text-align: center; line-height: 1.5; }

    .back-link { display: block; text-align: center; margin-top: 20px; font-size: 13px; color: var(--forest); font-weight: 700; text-decoration: none; }
    .back-link:hover { color: var(--forest-deep); }
</style>
