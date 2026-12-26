@extends('site.layout')

@section('title_key', 'site.faq.title')
@section('subtitle_key', 'site.faq.subtitle')

@section('content')
<section class="lp-section lp-ask">
    <div class="lp-wrap lp-wrap--narrow">
        <p class="lp-alert" id="pageError" hidden></p>

        <input type="search" id="faqSearch" class="lp-input lp-ask__search" maxlength="100">
        <div class="lp-ask__topics" id="topics">
            <button type="button" data-topic="all" aria-pressed="true" data-i18n="site.faq.all"></button>
            <button type="button" data-topic="parents" aria-pressed="false" data-i18n="site.faq.parents"></button>
            <button type="button" data-topic="nurseries" aria-pressed="false" data-i18n="site.faq.nurseries"></button>
            <button type="button" data-topic="payment" aria-pressed="false" data-i18n="site.faq.payment"></button>
        </div>

        <div class="lp-chat" id="list" data-rabbit="{{ asset('images/play/Animal-5-791x1024.png') }}"></div>
        <p class="lp-empty" id="emptyMsg" data-i18n="site.faq.empty" hidden></p>

        <div class="lp-endband">
            <p data-i18n="site.faq.more"></p>
            <a href="/contact" class="lp-btn" data-i18n="site.faq.contactUs"></a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
let faqs = [];
let topic = 'all';
let loaded = false;
const list = document.getElementById('list');
const search = document.getElementById('faqSearch');

// the questions have no category of their own, so it is read from their words
function topicOf(f) {
    const words = f.question_ar + ' ' + f.question_en;
    if (/دفع|إلغاء|استرداد|سعر|pay|cancel|refund|price/i.test(words)) return 'payment';
    if (/أسج[ّ]?ل حضانت|register.*nursery|nursery owner/i.test(words)) return 'nurseries';
    return 'parents';
}

function render() {
    const lang = getLang();
    const wanted = search.value.trim().toLowerCase();
    search.placeholder = t('site.faq.search');

    // An answer the visitor opened stays open when the list changes
    const open = new Set([...list.querySelectorAll('details[open]')].map((d) => d.dataset.id));
    const shown = faqs.filter((f) => (topic === 'all' || topicOf(f) === topic)
        && (f['question_' + lang] + ' ' + f['answer_' + lang]).toLowerCase().includes(wanted));

    list.replaceChildren(...shown.map((f) => {
        const item = mk('details', 'lp-chat__item');
        item.dataset.id = f.id;
        item.open = open.has(String(f.id));
        const rabbit = mk('img');
        rabbit.src = list.dataset.rabbit;
        rabbit.alt = '';
        const reply = mk('div', 'lp-chat__reply');
        reply.append(rabbit, mk('p', '', f['answer_' + lang]));
        item.append(mk('summary', '', f['question_' + lang]), reply);
        return item;
    }));

    document.getElementById('emptyMsg').hidden = !loaded || shown.length > 0;
}

document.getElementById('topics').addEventListener('click', (e) => {
    const button = e.target.closest('[data-topic]');
    if (!button) return;
    topic = button.dataset.topic;
    document.querySelectorAll('[data-topic]').forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
    render();
});
search.addEventListener('input', render);

async function loadFaqs() {
    const { ok, data } = await siteFetch('/faqs');

    if (!ok) {
        const error = document.getElementById('pageError');
        error.textContent = t('site.error');
        error.hidden = false;
        return;
    }

    faqs = data.faqs;
    loaded = true;
    render();
}

document.addEventListener('langchange', render);
search.placeholder = t('site.faq.search');
loadFaqs();
</script>
@endpush
