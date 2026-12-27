@extends('site.layout')

@section('title_key', 'site.faq.title')
@section('subtitle_key', 'site.faq.subtitle')

@section('content')
<section class="lp-section lp-ask">
    <div class="lp-wrap">
        <p class="lp-alert" id="pageError" hidden></p>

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
let picked = new Set();
const list = document.getElementById('list');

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
    // "all" shows a random six, each other button shows its own questions
    const shown = faqs.filter((f) => (topic === 'all' ? picked.has(f.id) : f.category === topic));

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

async function loadFaqs() {
    const { ok, data } = await siteFetch('/faqs');

    if (!ok) {
        const error = document.getElementById('pageError');
        error.textContent = t('site.error');
        error.hidden = false;
        return;
    }

    faqs = data.faqs;
    // chosen once, so the cards stay put while the visitor switches around
    picked = new Set(faqs.map((f) => [Math.random(), f.id]).sort((a, b) => a[0] - b[0]).slice(0, 6).map((p) => p[1]));
    loaded = true;
    render();
}

document.addEventListener('langchange', render);
loadFaqs();
</script>
@endpush
