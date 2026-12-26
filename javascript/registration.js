/* Admission form: four steps, checks, summary and sending. The server repeats every check. */
(() => {
    const bn = document.documentElement.lang === 'bn', T = (b, e) => bn ? b : e, $ = id => document.getElementById(id);
    const forms = [...document.querySelectorAll('form.apply')], type = forms[0].dataset.type, marks = [...document.querySelectorAll('.stepper li')];
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => `&#${c.charCodeAt(0)};`);
    const side = s => { const m = s.match(/^(.*?)\s*\((.*)\)$/); return m ? T(m[2], m[1]) : s; };
    const rules = {
        full_name_en: [/^[A-Za-z .'\-]{3,}$/, T('শুধু ইংরেজি অক্ষরে লিখুন।', 'Use English letters only.')],
        email: [/^[^@\s]+@[^@\s]+\.[^@\s]+$/, T('সঠিক ইমেইল ঠিকানা লিখুন।', 'Enter a valid email address.')],
        birth_cert_num: [/^\d{16,17}$/, T('জন্ম নিবন্ধন নম্বর ১৬ বা ১৭ সংখ্যার হয়।', 'A birth certificate number has 16 or 17 digits.')],
        transaction_id: [/^[A-Za-z0-9]{6,30}$/, T('অন্তত ৬টি অক্ষর ও সংখ্যা লিখুন।', 'Use 6 or more letters and numbers.')],
    };
    for (const id of ['guardian_phone', 'student_phone']) rules[id] = [/^01[3-9]\d{8}$/, T('১১ সংখ্যার মোবাইল নম্বর লিখুন, যেমন 01712345678।', 'Enter an 11-digit mobile number, like 01712345678.')];
    for (const id of ['nid_number', 'father_nid', 'mother_nid']) rules[id] = [/^\d{10}(\d{3})?(\d{4})?$/, T('এনআইডি ১০, ১৩ বা ১৭ সংখ্যার হয়।', 'An NID has 10, 13 or 17 digits.')];

    function mark(id, msg) {
        const el = $({ file_photo: 'upload_photo', file_certificate: 'upload_cert', file_birth_cert: 'upload_birth' }[id] || id), p = el && $('err_' + el.id);
        if (p) { p.textContent = msg; p.hidden = !msg; el.setAttribute('aria-invalid', !!msg); }
        return msg ? el : null;
    }
    function problem(el) {
        const file = el.files?.[0], value = file ? '' : el.value.trim();
        if (el.type === 'file') {
            if (!file) return T('ফাইলটি যোগ করুন।', 'Please add this file.');
            if (!el.accept.split(',').includes(file.type)) return el.id === 'upload_photo' ? T('JPG বা PNG ছবি দিন।', 'Use a JPG or PNG photo.') : T('PDF, JPG বা PNG দিন।', 'Use a PDF, or a JPG or PNG photo.');
            return file.size > el.dataset.mb * 1048576 ? T('ফাইলটি বেশি বড়।', `This file is larger than ${el.dataset.mb} MB.`) : '';
        }
        if (!value) return el.required ? T('এই ঘরটি পূরণ করুন।', 'Please fill this in.') : '';
        if (rules[el.id] && !rules[el.id][0].test(value)) return rules[el.id][1];
        return el.validity.valid ? '' : T('এই ঘরটি আবার দেখুন।', el.validity.patternMismatch ? 'Please check this number.' : el.validationMessage);
    }
    function check(form) {
        let first = null;
        form.querySelectorAll('[aria-describedby^=err_]').forEach(el => { first = mark(el.id, problem(el)) && !first ? el : first; });
        if (!first && form.dataset.part === 'academic' && type === 'hsc') {
            const p = $('err_subjects'), data = programSubjects[$('desired_group').value], n = chosen().length, four = fourth();
            p.textContent = n !== 3 && data?.optional.length ? T('ঠিক ৩টি বিষয় বেছে নিন।', 'Choose exactly 3 subjects.') : !four && data?.fourth.length ? T('চতুর্থ বিষয় বেছে নিন।', 'Choose a fourth subject.') : '';
            p.hidden = !p.textContent; if (p.textContent) first = $('subjects').querySelector('input');
        }
        first?.focus();
        return !first;
    }
    const show = i => {
        forms.forEach((f, n) => f.hidden = n !== i); marks.forEach((m, n) => n === i ? m.setAttribute('aria-current', 'step') : m.removeAttribute('aria-current'));
        if (i === 3) $('summary').innerHTML = summary();
        $('regForm').scrollIntoView({ block: 'start' });
    };
    forms.forEach((f, i) => f.addEventListener('submit', async e => {
        e.preventDefault();
        if (!check(f)) return;
        if (i < 3) return show(i + 1);
        $('ask').returnValue = ''; $('ask').showModal();
    }));
    document.querySelectorAll('[data-step]').forEach(b => b.addEventListener('click', () => show(+b.dataset.step)));
    $('ask').addEventListener('close', () => { if ($('ask').returnValue === 'yes') send(); });
    document.addEventListener('change', e => { if (e.target.getAttribute('aria-invalid') === 'true') mark(e.target.id, problem(e.target)); });

    const present = $('present_address'), permanent = $('permanent_address'), same = $('same_address');
    const copy = () => { permanent.readOnly = same.checked; if (same.checked) permanent.value = present.value; };
    same.addEventListener('change', copy); present.addEventListener('input', copy);
    document.querySelectorAll('[data-copy]').forEach(b => b.addEventListener('click', () => navigator.clipboard?.writeText(b.dataset.copy).then(() => { b.textContent = T('কপি হয়েছে', 'Copied'); })));

    /* HSC subjects: three electives and one different fourth subject */
    const chosen = () => [...document.querySelectorAll('[name=opt]:checked')].map(x => x.value), fourth = () => document.querySelector('[name=fourth]:checked')?.value || '';
    $('desired_group')?.addEventListener('change', e => {
        const d = programSubjects[e.target.value];
        const code = s => { const c = d.codes[s.replace(/\s*\(.*$/, '')] || {}; return esc(c.only || [c['1st'], c['2nd']].filter(Boolean).join(', ')).replace(/\d/g, n => bn ? '০১২৩৪৫৬৭৮৯'[n] : n); };
        const list = (title, items, kind, name) => items.length ? `<fieldset class="pick"><legend>${title}</legend>${items.map(s => `<label><input type="${kind}" name="${name}" value="${esc(s)}">${esc(side(s))}<span>${code(s)}</span></label>`).join('')}</fieldset>` : '';
        $('subjects').innerHTML = d ? `<p class="note">${T('বাংলা, ইংরেজি ও আইসিটি সবার জন্য বাধ্যতামূলক।', 'Bangla, English and ICT are compulsory for everyone.')}</p>`
            + list(T('তিনটি বিষয় বেছে নিন', 'Choose three subjects'), d.optional, 'checkbox', 'opt') + list(T('চতুর্থ বিষয়, একটি', 'Fourth subject, choose one'), d.fourth, 'radio', 'fourth') + '<p class="err" id="err_subjects" role="alert" hidden></p>' : '';
    });
    $('subjects').addEventListener('change', () => {
        $('err_subjects').hidden = true;
        const full = chosen().length >= 3;
        document.querySelectorAll('[name=opt]').forEach(x => { x.disabled = !x.checked && (full || x.value === fourth()); });
        document.querySelectorAll('[name=fourth]').forEach(x => { x.disabled = chosen().includes(x.value); });
    });

    const values = part => Object.fromEntries([...document.querySelectorAll(`form[data-part=${part}] [aria-describedby^=err_]`)].map(el => [el.id, el.value.trim()]));
    const summary = () => forms.filter(f => f.dataset.part !== 'files').flatMap(f => [...f.querySelectorAll('[aria-describedby^=err_]')]).filter(el => el.value)
        .map(el => [el.labels[0].firstChild.textContent, el.tagName === 'SELECT' ? el.selectedOptions[0].text : el.value])
        .concat(chosen().length ? [[T('বিষয়', 'Subjects'), chosen().map(side).join(', ')], [T('চতুর্থ বিষয়', 'Fourth subject'), side(fourth())]] : [])
        .map(([l, v]) => `<tr><td>${esc(l)}</td><td>${esc(v)}</td></tr>`).join('');

    async function send() {
        const btn = $('btnSubmit'), d = new FormData(), academic = values('academic'); btn.disabled = true;
        if (chosen().length) Object.assign(academic, { optional_subjects: chosen(), fourth_subject: fourth() });
        d.append('type', type); d.append('personal_data', JSON.stringify(values('personal'))); d.append('academic_data', JSON.stringify(academic));
        Object.entries(values('payment')).forEach(([k, v]) => d.append(k, v));
        document.querySelectorAll('input[type=file]').forEach(el => d.append(el.dataset.name, el.files[0]));
        const r = await fetch(window.BASE_URL + '/api/registration-submit.php', { method: 'POST', body: d }).then(x => x.json()).catch(() => null);
        btn.disabled = false;
        if (r?.success) {
            $('successSummary').innerHTML = summary(); $('successRefNumber').textContent = r.ref_number;
            $('regForm').hidden = true; $('regSuccess').hidden = false; $('regSuccess').focus(); scrollTo(0, 0);
            return;
        }
        // Go back to the first field the server did not accept
        let first = null;
        Object.entries(r?.errors || {}).forEach(([id, msg]) => { const el = mark(id, T('এই ঘরটি আবার দেখুন।', msg)); first ||= el; });
        if (first) { show(forms.indexOf(first.closest('form'))); first.focus(); }
        else mark('transaction_id', r?.message || T('সংযোগ নেই। আপনার উত্তরগুলো আছে, আবার চেষ্টা করুন।', 'No connection. Your answers are still here, so please try again.'));
    }
})();
