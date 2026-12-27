@extends('site.layout')

@section('title_key', 'site.faq.title')
@section('subtitle_key', 'site.faq.subtitle')

@section('content')
<section class="lp-section lp-ask">
    <div class="lp-wrap">
        <p class="lp-alert" id="pageError" hidden></p>

        <input type="search" id="faqSearch" class="lp-input lp-ask__search" maxlength="100">
        <div class="lp-ask__topics" id="topics">
            <button type="button" data-topic="all" aria-pressed="true" data-i18n="site.faq.all"></button>
            <button type="button" data-topic="parents" aria-pressed="false" data-i18n="site.faq.parents"></button>
            <button type="button" data-topic="nurseries" aria-pressed="false" data-i18n="site.faq.nurseries"></button>
            <button type="button" data-topic="payment" aria-pressed="false" data-i18n="site.faq.payment"></button>
        </div>

        <div class="lp-flips" id="list"></div>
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

// a card the visitor turned stays turned when the list changes
const turned = new Set();

// both faces sit on each other, so the card is as tall as the longer one
function card(f, lang) {
    const front = mk('span', 'lp-flip__face lp-flip__front');
    front.append(mk('b', '', '?'), mk('span', '', f['question_' + lang]));
    const back = mk('span', 'lp-flip__face lp-flip__back', f['answer_' + lang]);
    const inner = mk('span', 'lp-flip__inner');
    inner.append(front, back);

    const item = mk('button', 'lp-flip');
    item.type = 'button';
    item.append(inner);

    const show = (open) => {
        item.classList.toggle('is-turned', open);
        item.setAttribute('aria-pressed', String(open));
        front.setAttribute('aria-hidden', String(open));
        back.setAttribute('aria-hidden', String(!open));
    };
    item.addEventListener('click', () => {
        const open = !turned.has(f.id);
        turned[open ? 'add' : 'delete'](f.id);
        show(open);
    });
    show(turned.has(f.id));
    return item;
}

function render() {
    const lang = getLang();
    const wanted = search.value.trim().toLowerCase();
    search.placeholder = t('site.faq.search');

    const shown = faqs.filter((f) => (topic === 'all' || topicOf(f) === topic)
        && (f['question_' + lang] + ' ' + f['answer_' + lang]).toLowerCase().includes(wanted));

    list.replaceChildren(...shown.map((f) => card(f, lang)));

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
