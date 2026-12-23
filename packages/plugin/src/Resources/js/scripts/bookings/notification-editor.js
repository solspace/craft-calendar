(() => {
    function applyMarkdown(input, command) {
        const {value, selectionStart: start, selectionEnd: end} = input;
        const selection = value.slice(start, end);
        const wrappers = {bold: '**', italic: '*', code: '`'};
        const prefixes = {heading: '### ', quote: '> ', bullets: '- '};

        if (Object.hasOwn(wrappers, command)) {
            const wrapper = wrappers[command];
            input.setRangeText(wrapper + selection + wrapper, start, end, 'preserve');
            input.setSelectionRange(start + wrapper.length, end + wrapper.length);
        } else if (command === 'link') {
            const label = selection || 'link';
            const urlStart = start + label.length + 3;
            input.setRangeText('[' + label + '](https://)', start, end, 'end');
            input.setSelectionRange(urlStart, urlStart + 'https://'.length);
        } else if (Object.hasOwn(prefixes, command) || command === 'numbers') {
            const lineStart = start === 0 ? 0 : value.lastIndexOf('\n', start - 1) + 1;
            const nextBreak = value.indexOf('\n', end);
            const lineEnd = nextBreak === -1 ? value.length : nextBreak;
            const lines = value.slice(lineStart, lineEnd).split('\n');
            const formatted = lines.map((line, index) => (prefixes[command] ?? ((index + 1) + '. ')) + line);
            input.setRangeText(formatted.join('\n'), lineStart, lineEnd, 'end');
        }

        input.focus();
        input.dispatchEvent(new Event('input', {bubbles: true}));
    }

    function textareaCaret(input, position) {
        const mirror = document.createElement('div');
        const style = getComputedStyle(input);
        Object.assign(mirror.style, {
            position: 'fixed', left: '0', top: '0', visibility: 'hidden',
            boxSizing: 'border-box', width: input.clientWidth + 'px',
            whiteSpace: 'pre-wrap', overflowWrap: 'break-word',
            padding: style.padding, font: style.font, lineHeight: style.lineHeight,
            letterSpacing: style.letterSpacing, tabSize: style.tabSize, direction: style.direction,
        });
        mirror.textContent = input.value.slice(0, position);
        const marker = document.createElement('span');
        marker.textContent = input.value.slice(position) || '\u200b';
        mirror.append(marker);
        document.body.append(mirror);
        const caret = marker.getClientRects()[0];
        const bounds = input.getBoundingClientRect();
        mirror.remove();
        return {
            x: bounds.left + input.clientLeft + caret.left - input.scrollLeft,
            y: bounds.top + input.clientTop + caret.bottom - input.scrollTop,
        };
    }

    function mountVariablePicker(field, source, markdown, editor) {
        const picker = field.querySelector('[data-message-variables]');
        const options = [...picker.querySelectorAll('[data-message-variable]')];
        const aceInput = editor?.textInput.getElement();
        let input;
        let matches = [];
        let activeIndex = 0;
        let replacement;

        function close() {
            input?.removeAttribute('aria-activedescendant');
            input = null;
            picker.hidden = true;
        }

        function select(index, scroll = false) {
            activeIndex = index;
            const active = matches[index];
            for (const option of matches) {
                option.setAttribute('aria-selected', String(option === active));
            }
            input.setAttribute('aria-activedescendant', active.id);
            if (scroll) active.scrollIntoView({block: 'nearest'});
        }

        function positionPicker() {
            if (!input || picker.hidden) return;
            const position = input === aceInput ? editor.getCursorPosition() : null;
            const cursor = position ? editor.renderer.textToScreenCoordinates(position.row, position.column) : null;
            const point = cursor ? {x: cursor.pageX, y: cursor.pageY + editor.renderer.lineHeight} : textareaCaret(input, input.selectionStart);
            const bounds = (position ? editor.container : input).getBoundingClientRect();
            if (point.y < Math.max(0, bounds.top) || point.y > Math.min(window.innerHeight, bounds.bottom + 4)) {
                close();
                return;
            }
            const gap = 4;
            const maxX = document.documentElement.clientWidth - picker.offsetWidth - 8;
            const below = point.y + gap + picker.offsetHeight <= window.innerHeight - 8;
            picker.style.left = Math.max(8, Math.min(point.x, maxX)) + 'px';
            picker.style.top = Math.max(8, below ? point.y + gap : point.y - picker.offsetHeight - 22) + 'px';
        }

        function refresh() {
            const focused = document.activeElement;
            if (focused !== source && focused !== markdown && focused !== aceInput) {
                close();
                return;
            }
            const inAce = focused === aceInput;
            const position = inAce ? editor.getCursorPosition() : null;
            const documentModel = inAce ? editor.session.doc : null;
            const value = inAce ? editor.getValue() : focused.value;
            const start = inAce ? documentModel.positionToIndex(position) : focused.selectionStart;
            const collapsed = inAce ? editor.selection.isEmpty() : start === focused.selectionEnd;
            const token = collapsed && /\{\{[ \t]*([\w. -]*)$/.exec(value.slice(0, start));
            if (!token) {
                close();
                return;
            }
            const priorActive = input === focused ? matches[activeIndex] : null;
            const query = token[1].trim().toLowerCase().split(/\s+/);
            matches = options.filter(option => {
                option.hidden = !query.every(word => option.textContent.toLowerCase().includes(word));
                return !option.hidden;
            });
            if (!matches.length) {
                close();
                return;
            }
            input = focused;
            input.setAttribute('aria-controls', picker.id);
            input.setAttribute('aria-autocomplete', 'list');
            replacement = {
                start: token.index,
                end: start + (/^[\w.]*[ \t]*\}\}/.exec(value.slice(start))?.[0].length ?? 0),
            };
            picker.hidden = false;
            select(Math.max(0, matches.indexOf(priorActive)));
            positionPicker();
        }

        function insert(option) {
            const target = input;
            if (!target) return;
            const token = '{{ ' + option.dataset.messageVariable + ' }}';
            close();
            if (target === aceInput) {
                const doc = editor.session.doc;
                const end = editor.session.replace({
                    start: doc.indexToPosition(replacement.start),
                    end: doc.indexToPosition(replacement.end),
                }, token);
                editor.moveCursorToPosition(end);
                editor.selection.clearSelection();
            } else {
                target.setRangeText(token, replacement.start, replacement.end, 'end');
                target.dispatchEvent(new Event('input', {bubbles: true}));
            }
        }

        source.addEventListener('input', refresh);
        markdown.addEventListener('input', refresh);
        editor?.session.on('change', () => queueMicrotask(refresh));
        picker.addEventListener('pointerdown', event => event.preventDefault());
        picker.addEventListener('click', event => {
            const option = event.target.closest('[data-message-variable]');
            if (option) insert(option);
        });
        field.addEventListener('focusout', close);
        field.addEventListener('pointerdown', event => {
            if (!picker.contains(event.target)) close();
        });
        field.addEventListener('keydown', event => {
            if (picker.hidden || event.target !== input || event.metaKey || event.ctrlKey || event.altKey) return;
            const {key} = event;
            if (key === 'ArrowDown' || key === 'ArrowUp' || key === 'Enter' || (key === 'Tab' && !event.shiftKey) || key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                if (key === 'Escape') close();
                else if (key === 'Enter' || key === 'Tab') insert(matches[activeIndex]);
                else select((activeIndex + (key === 'ArrowDown' ? 1 : -1) + matches.length) % matches.length, true);
            } else if (['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(key)) {
                close();
            }
        }, true);
        window.addEventListener('scroll', event => {
            if (!(event.target instanceof Node) || !picker.contains(event.target)) positionPicker();
        }, true);
        window.addEventListener('resize', positionPicker);
    }

    function mountMessageEditors() {
        const editors = document.querySelectorAll('[data-booking-message-editor]');
        if (!editors.length) return;

        const appearance = document.createElement('span');
        appearance.hidden = true;
        appearance.style.color = 'light-dark(black, white)';
        document.body.append(appearance);
        const getTheme = () => getComputedStyle(appearance).color === 'rgb(255, 255, 255)'
            ? 'ace/theme/tomorrow_night'
            : 'ace/theme/textmate';
        const codeEditors = [];

        for (const field of editors) {
            const source = field.querySelector('[data-message-source]');
            const format = document.getElementById(source.id + 'Format');
            const code = field.querySelector('[data-message-ace]');
            const markdown = field.querySelector('[data-message-markdown]');
            const htmlPanel = field.querySelector('[data-message-panel="html"]');
            const markdownPanel = field.querySelector('[data-message-panel="markdown"]');
            const choices = field.querySelectorAll('[data-message-format]');
            let editor;

            function saveSource(value) {
                if (source.value === value) return;
                source.value = value;
                source.dispatchEvent(new Event('input', {bubbles: true}));
            }

            function showSelectedEditor() {
                const useMarkdown = format.value === 'markdown';
                markdownPanel.hidden = !useMarkdown;
                htmlPanel.hidden = useMarkdown;
                source.hidden = useMarkdown || !!editor;
                if (useMarkdown) {
                    markdown.value = source.value;
                } else if (editor) {
                    if (editor.getValue() !== source.value) editor.session.setValue(source.value);
                    editor.resize();
                }
                for (const button of choices) {
                    const selected = button.dataset.messageFormat === format.value;
                    button.classList.toggle('active', selected);
                    button.setAttribute('aria-pressed', String(selected));
                }
            }

            if (window.ace) {
                code.hidden = false;
                editor = window.ace.edit(code);
                editor.setOptions({theme: getTheme(), fontSize: 13, showPrintMargin: false});
                editor.renderer.setScrollMargin(8, 8);
                editor.session.setUseWorker(false);
                editor.session.setMode('ace/mode/twig');
                editor.session.setUseWrapMode(true);
                editor.session.setValue(source.value);
                editor.textInput.getElement().setAttribute('aria-labelledby', source.getAttribute('aria-labelledby'));
                editor.textInput.getElement().setAttribute('aria-describedby', source.getAttribute('aria-describedby'));
                editor.session.on('change', () => {
                    if (format.value === 'html') saveSource(editor.getValue());
                });
                new ResizeObserver(() => editor.resize()).observe(code);
                codeEditors.push(editor);
            }

            markdown.addEventListener('input', () => {
                if (format.value === 'markdown') saveSource(markdown.value);
            });
            field.querySelector('.booking-markdown-toolbar').addEventListener('click', event => {
                const button = event.target.closest('[data-markdown-command]');
                if (button) applyMarkdown(markdown, button.dataset.markdownCommand);
            });
            for (const button of choices) {
                button.addEventListener('click', () => {
                    if (format.value === button.dataset.messageFormat) return;
                    format.value = button.dataset.messageFormat;
                    showSelectedEditor();
                    format.dispatchEvent(new Event('change', {bubbles: true}));
                });
            }
            showSelectedEditor();
            mountVariablePicker(field, source, markdown, editor);
        }

        const updateTheme = () => {
            const theme = getTheme();
            for (const editor of codeEditors) {
                if (editor.getTheme() !== theme) editor.setTheme(theme);
            }
        };
        const observer = new MutationObserver(updateTheme);
        observer.observe(document.documentElement, {attributes: true});
        observer.observe(document.body, {attributes: true});
        matchMedia('(prefers-color-scheme: dark)').addEventListener('change', updateTheme);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mountMessageEditors, {once: true});
    } else {
        mountMessageEditors();
    }
})();
