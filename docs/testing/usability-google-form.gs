/**
 * Builds the Bantu Desa usability questionnaire as a Google Form.
 * Source of the wording: the "Kuesioner Kegunaan Bantu Desa" doc (short villager path).
 *
 * HOW TO USE
 *  1. Open https://script.google.com -> New project.
 *  2. Delete the sample code, paste this whole file, save.
 *  3. Choose the function at the top and click Run:
 *       buildFormIndonesia = Indonesian only (send this one to the village)
 *       buildForm          = Indonesian + a short English line (supervisor / report appendix)
 *     Google asks for permission once (to create a form in your Drive) -> allow.
 *  4. The Execution log shows two links: EDIT (for you) and SEND (for respondents).
 *  5. In the form: Settings -> "Collect email addresses" OFF, then
 *     Responses -> Link to Sheets. Test every path on a phone before sending.
 *
 * Running it again creates a NEW form (it never edits the old one).
 * Paper answers typed in later: mark those rows in the response Sheet (e.g. an extra column "kertas").
 *
 * Emoji only in section titles (navigation help). Never in answer options or the SUS
 * statements: that would change a validated scale and can bias answers.
 *
 * Flow (Google Forms can only branch on an answer, so SUS comes after the
 * path-specific questions; both paths share one SUS page = one set of columns):
 *   A consent (Tidak -> submit)
 *   B profile, B1 role ->  Warga        : C1 tasks -> E villager items -> D SUS -> G -> thanks
 *                          Admin        : C2 admin tasks -> F staff items -> D SUS -> G -> thanks
 *                          PIC / Kepala : C2 PIC tasks   -> F staff items -> D SUS -> G -> thanks
 */

var ID_ONLY = false;
var AGREE_OPTIONS = ['1 - Sangat tidak setuju', '2 - Tidak setuju', '3 - Netral',
                     '4 - Setuju', '5 - Sangat setuju', 'Tidak tahu'];
var OUTCOMES = ['Berhasil sendiri', 'Berhasil dengan bantuan', 'Tidak berhasil', 'Tidak dicoba'];

/** Indonesian with a short English line under each question (supervisor / report appendix). */
function buildForm() {
  ID_ONLY = false;
  build_();
}

/** Indonesian only: the version to send to villagers and staff. */
function buildFormIndonesia() {
  ID_ONLY = true;
  build_();
}

/** English part of a text, or nothing in the Indonesian-only version. */
function en_(s) {
  return ID_ONLY ? '' : s;
}

/** Help text: Indonesian part + optional English line. */
function help_(id, en) {
  var e = en_(en || '');
  return id && e ? id + '\n' + e : (id || e);
}

function build_() {
  var form = FormApp.create('Kuesioner Kegunaan Bantu Desa');
  form.setDescription(
    'Bantu kami membuat Bantu Desa lebih mudah dipakai!\n' +
    'Waktu: sekitar 10 menit (staf 15 menit). Isi setelah Anda mencoba Bantu Desa.' +
    en_('\nHelp us make Bantu Desa easier to use. About 10 minutes (staff 15).'));
  form.setCollectEmail(false);
  form.setProgressBar(true);
  form.setAllowResponseEdits(false);
  form.setShowLinkToRespondAgain(false);
  form.setConfirmationMessage('Terima kasih! Matur suksma 🙏 Jawaban Anda sudah terkirim.' +
    en_('\nThank you! Your answers have been sent.'));

  // ---------- A. Consent (first page) ----------
  form.addSectionHeaderItem()
    .setTitle('📋 Persetujuan')
    .setHelpText(
      'Kuesioner ini untuk tugas akhir mahasiswa HELP University (Malaysia).\n' +
      '• Sukarela: boleh berhenti kapan saja.\n' +
      '• Tanpa nama, nomor HP atau email.\n' +
      '• Jawaban hanya untuk penelitian dan perbaikan Bantu Desa.\n' +
      '• Jangan menulis data pribadi orang lain.' +
      en_('\nFor a HELP University final-year project. Voluntary and anonymous.'));
  var consent = form.addMultipleChoiceItem()
    .setTitle('A1. Saya sudah membaca keterangan di atas dan bersedia ikut.')
    .setHelpText(en_('I have read the above and agree to take part.'))
    .setRequired(true);

  // ---------- B. Profile ----------
  form.addPageBreakItem().setTitle('👤 Tentang Anda');
  var role = form.addMultipleChoiceItem()
    .setTitle('B1. Anda adalah...')
    .setHelpText(en_('Your role'))
    .setRequired(true);
  form.addMultipleChoiceItem()
    .setTitle('B2. Umur')
    .setHelpText(en_('Age'))
    .setChoiceValues(['Di bawah 18', '18-25', '26-40', '41-55', 'Di atas 55'])
    .setRequired(true);
  form.addMultipleChoiceItem()
    .setTitle('B3. Seberapa sering Anda memakai internet?')
    .setHelpText(en_('How often do you use the internet?'))
    .setChoiceValues(['Setiap hari', 'Beberapa kali seminggu', 'Jarang', 'Hampir tidak pernah'])
    .setRequired(true);

  var taskHelp = help_('Untuk setiap tugas: berhasil atau tidak, lalu seberapa mudah (1 = sangat sulit, 5 = sangat mudah).',
                       'For each task: outcome, then ease (1 = very difficult, 5 = very easy).');

  // ---------- C1. Villager tasks ----------
  var pageC1 = form.addPageBreakItem().setTitle('✅ Tugas yang Anda coba').setHelpText(taskHelp);
  addTasks(form, [
    ['C1.1', 'Bertanya kepada Sari', 'mis. cara mengurus surat domisili', 'Ask Sari a question'],
    ['C1.2', 'Mengirim laporan dari saran Sari', 'tombol "Kirim Laporan"', 'Send a report Sari suggested'],
    ['C1.3', 'Memeriksa ringkasan AI di formulir laporan', '', 'Check the AI summary'],
    ['C1.4', 'Melihat status laporan', 'di Laporan Saya', 'Track a report'],
    ['C1.5', 'Memberi rating laporan yang selesai', '', 'Rate a resolved report']
  ]);

  // ---------- E. Villager items ----------
  form.addPageBreakItem()
    .setTitle('💬 Pendapat Anda')
    .setHelpText(help_('1 = Sangat tidak setuju, 5 = Sangat setuju. Pilih "Tidak tahu" jika belum mencoba.',
                       '1 = strongly disagree, 5 = strongly agree.'));
  addAgreeItems(form, [
    ['E1', 'Jawaban Sari mudah dipahami.', "Sari's answers are easy to understand."],
    ['E2', 'Jawaban Sari sesuai dengan pertanyaan saya.', "Sari's answers match my question."],
    ['E3', 'Saat Sari tidak tahu jawabannya, saya tahu harus berbuat apa.', "When Sari can't answer, I know what to do next."],
    ['E4', 'Ringkasan AI menjelaskan masalah saya dengan benar.', 'The AI summary described my problem correctly.'],
    ['E5', 'Mengirim laporan tidak butuh banyak langkah.', "Sending a report doesn't take many steps."],
    ['E6', 'Arti setiap status laporan jelas bagi saya.', 'The meaning of each report status is clear.'],
    ['E7', 'Jika saya salah isi, pesan di layar menjelaskan cara memperbaikinya.', 'Error messages tell me how to fix a mistake.'],
    ['E8', 'Tulisan dan tombol mudah dibaca dan ditekan di HP.', 'Text and buttons are easy to read and tap on a phone.']
  ]);

  // ---------- C2. Admin tasks ----------
  var pageC2A = form.addPageBreakItem().setTitle('✅ Tugas yang Anda coba (Admin)').setHelpText(taskHelp);
  addTasks(form, [
    ['C2.1', 'Masuk di Portal Staf', '', 'Staff log in'],
    ['C2.2', 'Dari notifikasi ke laporan terkait', '', 'Notification to report'],
    ['C2.3', 'Menemukan laporan baru', 'di Laporan Masuk', 'Find a new report'],
    ['C2.4', 'Membaca saran AI', 'kategori, prioritas, PIC', 'Read the AI suggestion'],
    ['C2.5', 'Menyetujui saran AI', '', 'Approve'],
    ['C2.6', 'Mengubah saran AI lalu meneruskan', 'kategori / prioritas / PIC', 'Override'],
    ['C2.7', 'Membuat laporan untuk warga yang datang langsung', '', 'Walk-in report'],
    ['C2.8', 'Membaca Dasbor', '', 'Read the dashboard']
  ]);

  // ---------- C2. PIC / Kepala Desa tasks ----------
  var pageC2P = form.addPageBreakItem().setTitle('✅ Tugas yang Anda coba (PIC / Kepala Desa)').setHelpText(taskHelp);
  addTasks(form, [
    ['C2.1', 'Masuk di Portal Staf', '', 'Staff log in'],
    ['C2.2', 'Dari notifikasi ke laporan terkait', '', 'Notification to report'],
    ['C2.9', 'Menemukan laporan saya', 'di Laporan Saya', 'Find my assigned reports'],
    ['C2.10', 'Mengubah status laporan', 'Ditangguhkan / sedang ditangani', 'Change status'],
    ['C2.11', 'Memakai saran balasan AI', '', 'Use the AI reply draft'],
    ['C2.12', 'Menyelesaikan laporan', 'dengan catatan penyelesaian', 'Resolve a report'],
    ['C2.13', 'Melihat rating saya', 'di Tiket Diselesaikan', 'See my ratings']
  ]);

  // ---------- F. Staff items ----------
  var pageF = form.addPageBreakItem()
    .setTitle('💬 Pendapat Anda (Staf)')
    .setHelpText(help_('1 = Sangat tidak setuju, 5 = Sangat setuju. Pilih "Tidak tahu" jika bukan tugas Anda.',
                       '1 = strongly disagree, 5 = strongly agree.'));
  form.addSectionHeaderItem().setTitle('🤖 Saran AI');
  addAgreeItems(form, [
    ['F1', 'Saran kategori dari AI biasanya benar.', "The AI's category suggestion is usually right."],
    ['F2', 'Saran prioritas dari AI biasanya benar.', "The AI's priority suggestion is usually right."],
    ['F3', 'Saran PIC dari AI biasanya benar.', "The AI's PIC suggestion is usually right."],
    ['F4', 'Mengubah saran AI yang salah itu mudah.', 'Correcting a wrong AI suggestion is easy.'],
    ['F5', 'Keputusan akhir tetap di tangan saya, bukan AI.', 'The final decision stays with me, not the AI.']
  ]);
  form.addSectionHeaderItem().setTitle('📥 Mengelola laporan');
  addAgreeItems(form, [
    ['F6', 'Saya cepat menemukan laporan yang perlu ditangani.', 'I quickly find the reports I need to handle.'],
    ['F7', 'Ringkasan AI membantu saya cepat memahami laporan.', 'The AI summary helps me understand reports faster.'],
    ['F8', 'Label batas waktu membantu saya menentukan prioritas.', 'Deadline labels help me prioritise.'],
    ['F9', 'Saran balasan AI bisa dipakai dengan sedikit perubahan.', 'The AI reply draft is usable with small edits.'],
    ['F10', 'Notifikasi membantu saya tidak melewatkan laporan penting.', 'Notifications help me not miss important reports.']
  ]);
  form.addSectionHeaderItem().setTitle('📊 Dasbor dan pekerjaan');
  addAgreeItems(form, [
    ['F11', 'Dasbor mudah dibaca dan berguna.', 'The dashboard is easy to read and useful.'],
    ['F12', 'Bantu Desa mempercepat penanganan keluhan warga.', 'Bantu Desa makes handling complaints faster.'],
    ['F13', 'Sari menjawab pertanyaan rutin, jadi beban kerja saya berkurang.', 'Sari answering routine questions reduces my workload.'],
    ['F14', 'Saya ingin kantor desa terus memakai Bantu Desa.', 'I want the village office to keep using Bantu Desa.'],
    ['F15', 'Jika salah langkah, saya bisa memperbaikinya dengan mudah.', 'When I make a mistake, I recover easily.'],
    ['F16', 'Bantu Desa punya semua fungsi yang saya perlukan.', 'The system has all the functions I need.'],
    ['F17', 'Menangani satu laporan tidak butuh banyak langkah.', "Handling one report doesn't take many steps."]
  ]);

  // ---------- D. SUS (shared by both paths; wording must stay exactly as validated) ----------
  var pageD = form.addPageBreakItem()
    .setTitle('⭐ Kesan umum tentang Bantu Desa')
    .setHelpText(help_('Jawab sesuai kesan pertama. Jika ragu, pilih 3.', 'Answer quickly; if unsure, choose 3.'));
  var sus = [
    ['D1', 'Saya berpikir akan menggunakan sistem ini lagi.', 'I think that I would like to use this system frequently.'],
    ['D2', 'Saya merasa sistem ini rumit untuk digunakan.', 'I found the system unnecessarily complex.'],
    ['D3', 'Saya merasa sistem ini mudah digunakan.', 'I thought the system was easy to use.'],
    ['D4', 'Saya membutuhkan bantuan orang lain atau teknisi untuk menggunakan sistem ini.', 'I think that I would need the support of a technical person to use this system.'],
    ['D5', 'Saya merasa fitur-fitur sistem ini berjalan dengan semestinya.', 'I found the various functions in this system were well integrated.'],
    ['D6', 'Saya merasa ada banyak hal yang tidak konsisten pada sistem ini.', 'I thought there was too much inconsistency in this system.'],
    ['D7', 'Saya merasa orang lain akan cepat memahami cara menggunakan sistem ini.', 'I would imagine that most people would learn to use this system very quickly.'],
    ['D8', 'Saya merasa sistem ini membingungkan.', 'I found the system very cumbersome to use.'],
    ['D9', 'Saya merasa tidak ada hambatan dalam menggunakan sistem ini.', 'I felt very confident using the system.'],
    ['D10', 'Saya perlu membiasakan diri terlebih dahulu sebelum menggunakan sistem ini.', 'I needed to learn a lot of things before I could get going with this system.']
  ];
  sus.forEach(function (q) {
    form.addScaleItem()
      .setTitle(q[0] + '. ' + q[1])
      .setHelpText(en_(q[2]))
      .setBounds(1, 5)
      .setLabels('Sangat tidak setuju', 'Sangat setuju')
      .setRequired(true); // SUS needs all 10 answers
  });

  // ---------- G. Overall and comments ----------
  form.addPageBreakItem().setTitle('💡 Terakhir');
  form.addScaleItem()
    .setTitle('G1. Secara keseluruhan, seberapa puas Anda dengan Bantu Desa?')
    .setHelpText(en_('Overall satisfaction'))
    .setBounds(1, 5)
    .setLabels('Sangat tidak puas', 'Sangat puas');
  form.addParagraphTextItem()
    .setTitle('G2. Apa yang paling membingungkan? Di langkah mana?')
    .setHelpText(en_('What was most confusing, and at which step?'));
  form.addParagraphTextItem()
    .setTitle('G3. Fitur apa yang ingin ditambahkan?')
    .setHelpText(help_('mis. WhatsApp, SMS, bahasa Bali, unggah foto', 'What should be added?'));
  form.addSectionHeaderItem()
    .setTitle('🙏 Terima kasih!')
    .setHelpText('Masukan Anda sangat membantu memperbaiki Bantu Desa. Tekan "Kirim" di bawah.' +
      en_('\nThank you! Press "Submit" below.'));

  // ---------- Branching (set last: every page now exists) ----------
  consent.setChoices([
    consent.createChoice('Ya, saya bersedia' + en_(' (Yes)'), FormApp.PageNavigationType.CONTINUE),
    consent.createChoice('Tidak' + en_(' (No)'), FormApp.PageNavigationType.SUBMIT)
  ]);
  role.setChoices([
    role.createChoice('Warga Desa Punggul', pageC1),
    role.createChoice('Admin desa', pageC2A),
    role.createChoice('PIC (Kasi / Sekretaris Desa)', pageC2P),
    role.createChoice('Kepala Desa', pageC2P)
  ]);
  // Villagers finish E, then reach the C2-admin page break: jump to SUS instead.
  pageC2A.setGoToPage(pageD);
  // Admins finish C2-admin, then reach the C2-PIC page break: jump to F instead.
  pageC2P.setGoToPage(pageF);
  // PIC/Kepala: C2-PIC -> F -> D -> G follow the normal order.

  Logger.log('EDIT the form:  ' + form.getEditUrl());
  Logger.log('SEND this link: ' + form.getPublishedUrl());
}

/** Two questions per task: outcome (required) + ease 1-5 (optional). t = [code, task, example, English]. */
function addTasks(form, tasks) {
  tasks.forEach(function (t) {
    form.addMultipleChoiceItem()
      .setTitle(t[0] + ' ' + t[1])
      .setHelpText(help_(t[2] ? 'Contoh: ' + t[2] : '', t[3]))
      .setChoiceValues(OUTCOMES)
      .setRequired(true);
    form.addScaleItem()
      .setTitle(t[0] + ' Seberapa mudah?')
      .setHelpText('Lewati jika tidak dicoba.')
      .setBounds(1, 5)
      .setLabels('Sangat sulit', 'Sangat mudah');
  });
}

/** 1-5 agreement + "Tidak tahu" as one multiple-choice question per statement (no grids: they scroll sideways on phones). */
function addAgreeItems(form, items) {
  items.forEach(function (q) {
    form.addMultipleChoiceItem()
      .setTitle(q[0] + '. ' + q[1])
      .setHelpText(en_(q[2]))
      .setChoiceValues(AGREE_OPTIONS);
  });
}
