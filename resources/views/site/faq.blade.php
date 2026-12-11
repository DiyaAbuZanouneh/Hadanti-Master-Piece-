@extends('site.layout')

@section('title_key', 'site.faq.title')
@section('subtitle_key', 'site.faq.subtitle')

@section('content')
<section class="lp-section">
    <div class="lp-wrap lp-wrap--narrow">
        <p class="lp-alert" id="pageError" hidden></p>
        <div class="lp-faq" id="list"></div>
        <p class="lp-empty" id="emptyMsg" data-i18n="site.faq.empty" hidden></p>

        <div class="lp-actions">
            <span data-i18n="site.faq.more"></span>
            <a href="/contact" class="lp-btn lp-btn--ghost" data-i18n="site.faq.contactUs"></a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
let faqs = [];

function render() {
    const lang = getLang();

    // An answer the visitor opened stays open when the language changes
    const open = new Set([...document.querySelectorAll('#list details[open]')].map((d) => d.dataset.id));

    document.getElementById('list').replaceChildren(...faqs.map((f) => {
        const item = mk('details', 'lp-faq__item');
        item.dataset.id = f.id;
        item.open = open.has(String(f.id));
        item.append(mk('summary', '', f['question_' + lang]), mk('p', '', f['answer_' + lang]));
        return item;
    }));

    document.getElementById('emptyMsg').hidden = faqs.length > 0;
}

async function load() {
    const { ok, data } = await siteFetch('/faqs');

    if (!ok) {
        const error = document.getElementById('pageError');
        error.textContent = t('site.error');
        error.hidden = false;
        return;
    }

    faqs = data.faqs;
    render();
}

document.addEventListener('langchange', render);
load();
</script>
@endpush
