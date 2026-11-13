# Usability evaluation — Bantu Desa

Record of the usability questionnaire for the Desa Punggul helpdesk: what it
measures, how it was built, how to run and score it, and the references behind
it. Written 2026-11-12.

| Item | Where |
| --- | --- |
| Master text of the questionnaire (bilingual, with analyst notes) | Claude Doc "Kuesioner Kegunaan Bantu Desa": https://claude.ai/artifact/1fSdXL4cGNYEebz2dNcRWy |
| Google Form generator | [usability-google-form.gs](usability-google-form.gs) — run `buildFormIndonesia` (send this) or `buildForm` (+ English, for the appendix) |
| Automated test results (functional, not usability) | [test-results.txt](test-results.txt) |

**Status:** instrument designed and the Google Form script checked in a simulated
run (all four role paths, no English in the Indonesian build). **Not yet:** form
built and tested in Google, pilot with 2–3 villagers, ethics check with the
supervisor, Indonesian SUS wording checked against the source, data collection.
Results go in [section 7](#7-results).

## 1. Purpose

The automated tests (Laravel 322, Python 211) show the system **works**. This
evaluation checks whether it is **usable** by the people it was built for:
villagers of Desa Punggul and the village office staff (admin, PIC, Kepala
Desa). It is a *formative* usability evaluation: the main aim is to find where
real users struggle, then fix or record those problems.

## 2. Instrument

| Section | Content | Answered by | Basis |
| --- | --- | --- | --- |
| A Consent | Voluntary, anonymous, research use only; "Tidak" ends the form | everyone | research ethics |
| B Profile | Role (routes the form), age group, internet use | everyone | — |
| C Tasks | Per task: outcome (alone / with help / failed / not tried) + ease 1–5 (Single Ease Question). Villagers 5 tasks; admin 8; PIC / Kepala Desa 7 | by role | Assila et al. (2016); Sauro & Dumas (2009); Tedesco & Tullis (2006) |
| D SUS | The 10 System Usability Scale statements in Indonesian, 1–5, all required | everyone | Brooke (1996); Sharfina & Santoso (2016) |
| E Villager items | 8 statements (Sari's answers, AI summary, steps, status names, error messages, readability), 1–5 + "Tidak tahu" | villagers | adapted from the CSUQ subscales, Lewis (1995) |
| F Staff items | 17 statements (AI triage, handling reports, dashboard, workload), 1–5 + "Tidak tahu" | staff | adapted from the CSUQ subscales, Lewis (1995) |
| G Final | Overall satisfaction 1–5, most confusing step, features wanted | everyone | — |

Length: villagers 35 questions (about 10 minutes), admin 50, PIC / Kepala Desa
48 (about 15 minutes).

Form order (Google Forms can only branch on an answer, so SUS comes after the
role-specific questions and all respondents share one set of SUS columns):

- Warga → C1 tasks → E → D (SUS) → G
- Admin desa → C2 admin tasks → F → D (SUS) → G
- PIC (Kasi / Sekretaris Desa) and Kepala Desa → C2 PIC tasks → F → D (SUS) → G

### Design decisions

- **SUS as the headline score.** It is short (10 items), reliable (alpha
  0.92 in the Assila et al. review), has a published Indonesian adaptation and
  a benchmark (68). It covers only 4 of the 15 criteria in Assila et al.
  (2016), so it says *how usable* overall but not *where* the problems are;
  sections C, E and F fill that gap.
- **Not the CSUQ itself.** The CSUQ (Lewis, 1995) suits field studies but has
  19 items on a 7-point scale anchored 1 = strongly agree, too long and easy to
  misread for villagers. E and F borrow its three subscales (system
  usefulness, information quality, interface quality). Report them as
  "adapted from", not as CSUQ scores.
- **One ease rating per task (SEQ), not the 3-item ASQ.** Assila et al. report
  the single ease question as the most sensitive post-task measure in the
  comparisons they review, especially with small samples.
- **"Tidak dicoba" / "Tidak tahu" kept.** Without them, people who did not
  reach a task (e.g. rating needs a resolved report) would invent an answer.
  Lewis (1995) also keeps N/A outside the scale and averages only the items
  answered. SUS has no such option: all 10 answers are needed for a score.
- **Coverage check.** Every criterion from ISO 9241-11, Scapin & Bastien and
  ISO/WD 9241-112 used by Assila et al. (2016) was mapped to at least one
  item, except villager discriminability and explicit control, which are
  asked as spoken prompts in supervised sessions (mapping table in the
  doc's analyst notes).
- **Villager path shortened** from about 53 to 35 answers (2026-11-12): long
  phone forms lose older and less-online respondents, the very people the
  system must work for. The cut items became spoken prompts.
- **Mobile-friendly form.** One question per statement (no grids, which scroll
  sideways on phones), emoji only in section titles (never in answer options
  or SUS statements), Indonesian-only version for respondents.
- **Hands-on, not video.** SUS and the task section need real use; a video
  would measure the video. A video + short TAM-style acceptance survey
  (Davis, 1989) is an optional *separate* study, reported separately.
- **Chatbot-specific scale considered, not used.** The Indonesian BUS-42
  (Santoso et al., 2026) evaluates chatbots like Sari, but 42 items is too
  long next to SUS; cite it as the alternative considered.

## 3. Participants and procedure

- **Target:** at least 5 villagers **and** 5 staff (6 staff accounts exist);
  8–12 villagers if possible. About 5 users reveal most major usability
  problems (Nielsen & Landauer, 1993); SUS stabilises at about 12–14
  (Tullis & Stetson, 2004), so with 5 villagers the SUS result is indicative,
  not conclusive.
- **Sessions:** short supervised sessions at the kantor desa or balai banjar.
  Each person tries the tasks on the live site (https://bantudesa.dpdns.org),
  thinking aloud; the researcher notes where they hesitate, whether each task
  succeeded and roughly how long it took; then they fill in the form and
  answer the spoken prompts (in the doc's analyst notes).
- A staff member resolves each test report during the session so the villager
  can do the rating task (C1.5).
- Paper copies (form → ⋮ → Print) for anyone without a phone; type the answers
  into the same form afterwards and mark those rows "kertas" in the Sheet.

### Before the first session

- [ ] Ethics: ask the supervisor whether HELP University needs approval or a
      signed consent form for a survey of villagers
- [ ] Check D1–D10 word for word against Sharfina & Santoso (2016) (HELP
      library, IEEE Xplore); fix the script if they differ
- [ ] Change the staff passwords in Kelola Staf (the dev passwords are also
      the live ones); rotate the Gemini key
- [ ] Run `buildFormIndonesia`, fill the form once per role on a phone,
      link responses to Sheets, collect-email OFF
- [ ] Pilot with 2–3 villagers, fix unclear wording, delete pilot responses
- [ ] Gemini free tier = 500 requests/day (about 120–150 Sari messages for all
      testers together): spread sessions over days; no test batches that day

### After the last session

- [ ] Remove test reports' resolutions from Sari's knowledge base (DO9 steps
      in CLAUDE.md) so they don't change Sari's answers
- [ ] Note which accounts / reports were test data

## 4. Scoring and analysis

**SUS (per person, 0–100):** odd items score − 1, even items 5 − score, sum
× 2.5. Report each person's score, the mean and the range, for villagers and
staff separately; compare with 68 (average) and the Bangor et al. (2009)
bands (≥ 80.3 excellent, 68–80.3 good, 51–68 OK, < 51 poor). A respondent
missing any D item gets no SUS score.

**Tasks (C):** per task, "x of n succeeded alone" and the mean ease; a task
under about 80 % unaided success or under 3.5 ease is a finding. "Tidak
dicoba" is counted separately, not averaged.

**E / F:** per item, the mean of the answers given ("Tidak tahu" left out and
counted). With fewer than about 20 respondents, report items one by one; skip
Cronbach's alpha and subgroup comparisons (too few people for them to mean
anything), and avoid percentages like "80 % agreed" with n = 5.

**Open answers (G2, G3, spoken prompts):** group into themes (wording, speed,
trust in AI, missing features, language), count them, quote one or two.

**Findings table for the report:** finding → evidence (task / item / quote) →
severity → fix made or recommended. Even one or two fixes shown before and
after are strong evidence.

## 5. Limitations (state them in the report)

- Small, non-random sample (convenience sampling through the village office).
- Respondents may rate kindly to please the researcher or village officials
  (social desirability); the researcher also built the system.
- SUS wording is an adaptation; E/F items are new and not psychometrically
  validated.
- Live system with a free-tier AI quota and one shared database for dev and
  live.

## 6. Mapping to the report

- Methodology: sections 2–4 above (instrument, sampling, procedure, analysis).
- Evaluation chapter: SUS result vs benchmark, task success table, item means,
  themes, findings → fixes table, limitations.
- Appendix: the bilingual form (`buildForm`), consent text, analyst notes.

## 7. Results

*To be filled after data collection.*

| | Villagers | Staff |
| --- | --- | --- |
| Responses (n) | | |
| SUS mean (range) | | |
| Tasks fully successful alone | | |
| Main problems found | | |

## 8. References

Checked = seen in a source the student holds (the two PDFs used on
2026-11-12) or confirmed by a search; **verify** = written from memory, check
before citing.

1. Assila, A., de Oliveira, K. M., & Ezzedine, H. (2016). Standardized usability questionnaires: Features and quality focus. *Electronic Journal of Computer Science and Information Technology (eJCSIT)*, 6(1), 15–31. — checked (PDF)
2. Bangor, A., Kortum, P., & Miller, J. (2009). Determining what individual SUS scores mean: Adding an adjective rating scale. *Journal of Usability Studies*, 4(3), 114–123. — **verify**
3. Brooke, J. (1996). SUS: A "quick and dirty" usability scale. In P. W. Jordan, B. Thomas, B. A. Weerdmeester & I. L. McClelland (Eds.), *Usability Evaluation in Industry* (pp. 189–194). Taylor & Francis. — checked (Assila et al. reference list)
4. Davis, F. D. (1989). Perceived usefulness, perceived ease of use, and user acceptance of information technology. *MIS Quarterly*, 13(3), 319–340. — checked (Assila et al. reference list)
5. ISO 9241-11 (1998). *Ergonomic requirements for office work with visual display terminals (VDTs) — Part 11: Guidance on usability*. ISO. — checked (Assila et al. reference list)
6. Lewis, J. R. (1995). IBM computer usability satisfaction questionnaires: Psychometric evaluation and instructions for use. *International Journal of Human-Computer Interaction*, 7(1), 57–78. — checked (Assila et al. reference list; the student's PDF is the earlier IBM Technical Report 54.786, 1993, same content)
7. Lewis, J. R., Utesch, B. S., & Maher, D. E. (2013). UMUX-LITE: When there's no time for the SUS. *Proceedings of CHI 2013*, 2099–2102. — checked (Assila et al. reference list)
8. Nielsen, J., & Landauer, T. K. (1993). A mathematical model of the finding of usability problems. *Proceedings of INTERCHI '93*, 206–213. — **verify**
9. Nunnally, J. C. (1978). *Psychometric theory* (2nd ed.). McGraw-Hill. — checked (Lewis, 1993 reference list)
10. Santoso, H. B., Budiarti, Schrepp, M., Suryani, M., Aji, R. F., Nadine, E. J., & Chalid, D. A. (2026). An Indonesian adaptation of the Bot Usability Scale full version (BUS-42). *Jurnal Sistem Informasi*, 22(1), from p. 33. — checked (article PDF, first pages); full page range **verify**
11. Sauro, J., & Dumas, J. S. (2009). Comparison of three one-question, post-task usability questionnaires. *Proceedings of CHI 2009*, 1599–1608. — checked (Assila et al. reference list)
12. Scapin, D. L., & Bastien, J. M. C. (1997). Ergonomic criteria for evaluating the ergonomic quality of interactive systems. *Behaviour & Information Technology*, 16(4/5), 220–231. — checked (Assila et al. reference list)
13. Sharfina, Z., & Santoso, H. B. (2016). An Indonesian adaptation of the System Usability Scale (SUS). *2016 International Conference on Advanced Computer Science and Information Systems (ICACSIS)*, 145–148. IEEE. — citation confirmed by search; **item wording not yet checked**
14. Tedesco, D. P., & Tullis, T. S. (2006). A comparison of methods for eliciting post-task subjective ratings in usability testing. *Usability Professionals Association Conference*. — checked (Assila et al. reference list)
15. Tullis, T. S., & Stetson, J. N. (2004). A comparison of questionnaires for assessing website usability. *Usability Professionals Association Conference*, Minneapolis. — checked (Assila et al. reference list)
