var themeIndex = 0;

const edits = [
    {
        wiki: 'enwiki', title: 'Northbay lighthouse', user: 'SampleEditor1', namespace: 'Main',
        comment: 'Correct the opening year', context: 'The lighthouse stands at the north end of the harbour.',
        before: 'The lamp was first lit in <del class="diffchange">1984</del>.',
        after: 'The lamp was first lit in <ins class="diffchange">1894</ins>.'
    },
    {
        wiki: 'eswiki', title: 'Jardín de las Nubes', user: 'SampleEditor2', namespace: 'Main',
        comment: 'Añadir el horario', context: 'El jardín botánico está cerca del río.',
        before: 'El jardín abre todos los días.',
        after: 'El jardín abre todos los días <ins class="diffchange">de 9 a 18 horas</ins>.'
    },
    {
        wiki: 'arwiki', title: 'نقاش:مكتبة المدينة', user: 'SampleEditor3', namespace: 'Talk',
        comment: 'تصحيح', context: 'افتتحت المكتبة في الربيع.',
        before: 'تحتوي المكتبة على <del class="diffchange">خمسة</del> أقسام.',
        after: 'تحتوي المكتبة على <ins class="diffchange">ثلاثة</ins> أقسام.'
    }
];

const settings = document.getElementById('settingsOverlay');
const overlay = document.getElementById('POOverlay');
const drawer = document.getElementById('eqBody');
const frame = document.getElementById('page');
const queue = document.getElementById('queue');
let selected = 0;
let diffStart, diffEnd;

function toggleMDrawer() {
    drawer.classList.toggle('eq__body__active');
}

function openPO() {
    settings.style.display = 'grid';
    settings.classList.add('po__active');
    overlay.classList.add('po__overlay__active');
}

function closePO() {
    settings.style.display = 'none';
    settings.classList.remove('po__active');
    overlay.classList.remove('po__overlay__active');
}

function selectEdit(index) {
    selected = (index + edits.length) % edits.length;
    const edit = edits[selected];
    drawer.classList.remove('eq__body__active');
    queue.querySelectorAll('[ng-repeat]').forEach((row, i) => {
        row.setAttribute('aria-current', i === selected);
    });
    document.getElementById('userLinkSpec').textContent = edit.user;
    document.getElementById('ns').textContent = edit.namespace;
    document.getElementById('wiki').textContent = edit.wiki;
    document.getElementById('pageLinkSpec').textContent = edit.title;
    document.getElementById('com').textContent = edit.comment;
    $descriptionContainer.style.marginTop = '0px';
    const context = '<td class="diff-marker"></td><td class="diff-context" dir="auto">' + edit.context + '</td>';
    frame.srcdoc = setStrTheme(diffStart, '{' + document.documentElement.style.cssText + '}') +
        '<tr>' + context + context + '</tr><tr>' +
        '<td class="diff-marker">−</td><td class="diff-deletedline" dir="auto">' + edit.before + '</td>' +
        '<td class="diff-marker">+</td><td class="diff-addedline" dir="auto">' + edit.after + '</td></tr>' + diffEnd;
}

function keyDownFunctOutside(keyCode) {
    if (keyCode === 27) {
        closePO();
        closeSidebar();
        drawer.classList.remove('eq__body__active');
    } else if (!settings.classList.contains('po__active')) {
        if (keyCode === 32 || keyCode === 39) selectEdit(selected + 1);
        if (keyCode === 37) selectEdit(selected - 1);
    }
}

function fillQueue() {
    const template = queue.querySelector('[ng-repeat]');
    template.remove();
    edits.forEach((edit, index) => {
        const row = template.cloneNode(true);
        row.querySelector('.queue-col').remove();
        row.querySelector('.queue-wikiname').textContent = edit.wiki;
        row.querySelector('.queue-title').textContent = edit.title;
        row.querySelector('.queue-username').textContent = edit.user;
        row.onclick = () => selectEdit(index);
        queue.appendChild(row);
    });
    document.querySelector('.drawer-btn__edits-count').textContent = edits.length;
    document.getElementById('next-diff').onclick = () => selectEdit(selected + 1);
    document.getElementById('back').onclick = () => selectEdit(selected - 1);
    document.getElementById('btn-home').onclick = () => {
        closeSidebar();
        selectEdit(0);
    };
    document.onkeydown = event => {
        if (!event.ctrlKey && !event.altKey && !event.metaKey) keyDownFunctOutside(event.keyCode);
    };
}

async function loadPreview() {
    const [start, end, languages, english] = await Promise.all([
        fetch('templates/diffStart.html').then(response => response.text()),
        fetch('templates/diffEnd.html').then(response => response.text()),
        fetch('php/localisation.php?init').then(response => response.json()),
        fetch('i18n/en.json').then(response => response.json())
    ]);
    diffStart = start.replace(/__SWVIEWER_ORIGIN__/g, window.origin);
    diffEnd = end;

    document.querySelectorAll('.sidebar__options > div:not(#btn-home, #btn-settings), #control > div:not(#back), #presetsArrow, #editCurrentPreset, #moreOptionBtnMobile, #presetBody, #notificationFabBase, #patrol-container').forEach(element => {
        element.inert = true;
        element.classList.add('disabled');
        element.removeAttribute('onclick');
    });
    document.getElementById('next-diff-title').textContent = '[tooltip-m-next-difference]';
    const labels = [];
    document.querySelectorAll('.custom-lang').forEach(element => {
        for (const node of [...element.attributes, ...element.childNodes]) {
            const match = node.nodeValue?.match(/^\[([\w-]+)\]$/);
            if (match && english[match[1]]) labels.push([node, match[1]]);
        }
    });
    const preferences = document.getElementById('previewPreferences');
    const storageKey = preferences && 'swviewer.staging.' + preferences.dataset.user;
    const language = document.getElementById('languageSelector');
    const theme = document.getElementById('themeSelector');
    for (const [code, [name]] of Object.entries(languages)) language.add(new Option(name, code));
    language.value = 'en';
    loadThemeList();
    if (storageKey) {
        try {
            const saved = JSON.parse(localStorage.getItem(storageKey));
            if (typeof saved?.language === 'string' && Object.hasOwn(languages, saved.language)) language.value = saved.language;
            if (typeof saved?.theme === 'string' && Object.hasOwn(THEME, saved.theme)) theme.value = saved.theme;
        } catch {
            preferences.textContent = 'Could not restore preview preferences.';
        }
    }
    function savePreferences() {
        if (!storageKey) return;
        try {
            localStorage.setItem(storageKey, JSON.stringify({ language: language.value, theme: theme.value }));
            preferences.textContent = 'Theme and language saved in this browser.';
        } catch {
            preferences.textContent = 'Could not save preview preferences in this browser.';
        }
    }
    language.onchange = async event => {
        const code = language.value;
        const messages = code === 'en' ? english : await fetch('i18n/' + code + '.json').then(response => response.json());
        if (language.value !== code) return;
        document.documentElement.lang = code;
        document.documentElement.dir = languages[code][1];
        labels.forEach(([node, key]) => node.nodeValue = messages[key] || english[key]);
        if (event) savePreferences();
    };
    await language.onchange();
    theme.onchange = event => {
        themeIndex = theme.selectedIndex;
        if (themeIndex === 4) setSystemDefaultTheme();
        else changeTheme(themeIndex);
        if (event) savePreferences();
    };
    theme.onchange();
    fillQueue();
    document.getElementById('loading').remove();
    document.getElementById('app').style.display = 'block';
    document.getElementById('controlsBase').style.display = 'block';
    $descriptionContainer.style.display = 'grid';
    frame.style.display = 'block';
    selectEdit(0);
}

loadPreview().catch(error => {
    document.getElementById('loading').textContent = 'Could not load the preview. Reload to try again.';
    console.error(error);
});
