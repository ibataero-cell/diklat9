/* =========================================================
   Admin dashboard - chart dan modal edit kandidat
   ========================================================= */
(function () {
    'use strict';

    var dataElement = document.getElementById('adminChartData');
    var chartFont = "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif";

    function initCharts() {
        if (!dataElement || typeof window.Chart === 'undefined') {
            return;
        }

        var data;

        try {
            data = JSON.parse(dataElement.textContent);
        } catch (error) {
            return;
        }

        window.PASSMEKSA_ADMIN_CHARTS = window.PASSMEKSA_ADMIN_CHARTS || {};

        var barCanvas = document.getElementById('voteChart');

        if (barCanvas) {
            window.PASSMEKSA_ADMIN_CHARTS.vote = new window.Chart(barCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: data.labels || [],
                    datasets: [{
                        label: 'Suara',
                        data: data.votes || [],
                        backgroundColor: ['#214779', '#c9a45c', '#2f5f9e', '#b08a3e', '#143459'],
                        borderRadius: 7,
                        maxBarThickness: 46
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0d2340',
                            titleFont: { family: chartFont, size: 11 },
                            bodyFont: { family: chartFont, size: 11 },
                            padding: 10,
                            cornerRadius: 8
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(20, 32, 51, 0.07)' },
                            ticks: { color: '#5f6f88', font: { family: chartFont, size: 9 }, precision: 0 }
                        },
                        x: {
                            grid: { display: false },
                            ticks: {
                                color: '#5f6f88',
                                font: { family: chartFont, size: 9 },
                                maxRotation: 30,
                                minRotation: 0
                            }
                        }
                    }
                }
            });
        }

        var genCanvas = document.getElementById('genChart');

        if (genCanvas) {
            window.PASSMEKSA_ADMIN_CHARTS.gen = new window.Chart(genCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: data.genLabels,
                    datasets: [{
                        data: data.genVotes || [],
                        backgroundColor: ['#214779', '#c9a45c', '#2f5f9e', '#b08a3e', '#143459'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                color: '#5f6f88',
                                font: { family: chartFont, size: 9 },
                                boxWidth: 9,
                                boxHeight: 9,
                                padding: 9
                            }
                        },
                        tooltip: {
                            backgroundColor: '#0d2340',
                            titleFont: { family: chartFont, size: 11 },
                            bodyFont: { family: chartFont, size: 11 },
                            padding: 10,
                            cornerRadius: 8
                        }
                    },
                    cutout: '70%'
                }
            });
        }
    }

    initCharts();

    var LIST_MARKER_PATTERN = /^(?:\d+\s*[.)\]:-]\s*|\(\d+\)\s*|[-*•·–—](?:\s+|$))/;

    function stripListMarker(line) {
        var value = String(line);
        for (var i = 0; i < 4; i++) {
            var next = value.replace(LIST_MARKER_PATTERN, '');
            if (next === value) {
                break;
            }
            value = next;
        }
        return value;
    }

    function lineMarkerLength(line) {
        return line.length - stripListMarker(line).length;
    }

    function splitListLines(value) {
        return String(value).replace(/\r\n?/g, '\n').split('\n');
    }

    function cleanMissionLines(raw) {
        return splitListLines(raw)
            .map(function (line) {
                return stripListMarker(line).trim();
            })
            .filter(function (line) {
                return line !== '';
            });
    }

    function formatNumberedValue(raw) {
        var lines = cleanMissionLines(raw);

        if (!lines.length) {
            return '1. ';
        }

        return lines.map(function (line, index) {
            return (index + 1) + '. ' + line;
        }).join('\n');
    }

    function listCaretPosition(contents, lineIndex, offset) {
        var position = 0;
        var i;

        for (i = 0; i < lineIndex; i++) {
            position += String(i + 1).length + 2 + contents[i].length + 1;
        }

        position += String(lineIndex + 1).length + 2;
        position += Math.max(0, Math.min(Number(offset) || 0, contents[lineIndex].length));

        return position;
    }

    function writeNumberedContents(textarea, contents, caretLineIndex, caretOffset) {
        var output = [];
        var mappedIndex = -1;
        var i;

        for (i = 0; i < contents.length; i++) {
            var content = String(contents[i]);
            var isEmpty = content.trim() === '';

            if (isEmpty && i !== caretLineIndex) {
                continue;
            }

            if (i === caretLineIndex) {
                mappedIndex = output.length;
            }

            output.push(isEmpty ? '' : content);
        }

        if (!output.length) {
            output.push('');
            mappedIndex = 0;
        }

        if (mappedIndex < 0) {
            mappedIndex = Math.max(0, Math.min(caretLineIndex, output.length - 1));
        }

        var offset = Math.max(0, Math.min(Number(caretOffset) || 0, output[mappedIndex].length));
        var newValue = output.map(function (line, index) {
            return (index + 1) + '. ' + line;
        }).join('\n');
        var caret = listCaretPosition(output, mappedIndex, offset);

        if (textarea.value !== newValue) {
            textarea.value = newValue;
        }

        if (textarea.selectionStart !== caret || textarea.selectionEnd !== caret) {
            textarea.setSelectionRange(caret, caret);
        }
    }

    function lineStartAt(value, position) {
        if (position <= 0) {
            return 0;
        }
        return value.lastIndexOf('\n', position - 1) + 1;
    }

    function lineIndexAt(value, position) {
        return value.slice(0, position).split('\n').length - 1;
    }

    function clampNumberedCaret(textarea) {
        if (typeof textarea.selectionStart !== 'number' || textarea.selectionStart !== textarea.selectionEnd) {
            return;
        }

        var value = textarea.value;
        var position = textarea.selectionStart;
        var lineStart = lineStartAt(value, position);
        var lineEnd = value.indexOf('\n', position);
        if (lineEnd === -1) {
            lineEnd = value.length;
        }

        var contentStart = lineStart + lineMarkerLength(value.slice(lineStart, lineEnd));
        if (position < contentStart) {
            textarea.setSelectionRange(contentStart, contentStart);
        }
    }

    function normalizeNumberedInput(textarea) {
        var value = textarea.value;
        var lines = splitListLines(value);
        var selectionStart = typeof textarea.selectionStart === 'number' ? textarea.selectionStart : value.length;
        var starts = [];
        var offset = 0;
        var caretLine = lines.length - 1;
        var i;

        for (i = 0; i < lines.length; i++) {
            starts.push(offset);
            offset += lines[i].length + 1;
        }

        for (i = 0; i < lines.length; i++) {
            var lineStart = starts[i];
            var lineEnd = lineStart + lines[i].length;
            if (selectionStart >= lineStart && selectionStart <= lineEnd) {
                caretLine = i;
                break;
            }
        }

        var markerLength = lineMarkerLength(lines[caretLine]);
        var contentOffset = Math.max(0, selectionStart - starts[caretLine] - markerLength);
        var contents = lines.map(stripListMarker);

        writeNumberedContents(textarea, contents, caretLine, contentOffset);
    }

    function handleNumberedKeydown(event) {
        if (event.isComposing || event.altKey || event.ctrlKey || event.metaKey) {
            return;
        }

        var textarea = event.currentTarget;
        var value = textarea.value;
        var start = textarea.selectionStart;
        var end = textarea.selectionEnd;

        if (event.key === 'Enter') {
            event.preventDefault();

            if (start !== end) {
                value = value.slice(0, start) + value.slice(end);
                textarea.value = value;
                start = end;
            }

            var lines = splitListLines(value);
            var lineIndex = lineIndexAt(value, start);
            var lineStart = lineStartAt(value, start);
            var lineEnd = value.indexOf('\n', start);
            if (lineEnd === -1) {
                lineEnd = value.length;
            }

            var line = value.slice(lineStart, lineEnd);
            var contentStart = lineStart + lineMarkerLength(line);
            var content = value.slice(contentStart, lineEnd);

            if (content.trim() === '') {
                textarea.setSelectionRange(contentStart, contentStart);
                return;
            }

            var offset = Math.max(0, Math.min(start - contentStart, content.length));
            var before = content.slice(0, offset);
            var after = content.slice(offset);
            var contents = [];
            var insertedLineIndex = -1;
            var i;

            for (i = 0; i < lines.length; i++) {
                var item = stripListMarker(lines[i]);

                if (i === lineIndex) {
                    contents.push(before);
                    contents.push(after);
                    insertedLineIndex = contents.length - 1;
                } else if (item.trim() !== '') {
                    contents.push(item);
                }
            }

            writeNumberedContents(textarea, contents, insertedLineIndex, 0);
            return;
        }

        if (start !== end) {
            return;
        }

        if (event.key === 'Backspace') {
            var backspaceLineStart = lineStartAt(value, start);
            var backspaceLineEnd = value.indexOf('\n', start);
            if (backspaceLineEnd === -1) {
                backspaceLineEnd = value.length;
            }

            var backspaceLine = value.slice(backspaceLineStart, backspaceLineEnd);
            var contentStartBackspace = backspaceLineStart + lineMarkerLength(backspaceLine);

            if (start > contentStartBackspace) {
                return;
            }

            event.preventDefault();
            var backspaceIndex = lineIndexAt(value, backspaceLineStart);

            if (backspaceIndex <= 0) {
                textarea.setSelectionRange(contentStartBackspace, contentStartBackspace);
                return;
            }

            var backspaceLines = splitListLines(value);
            var backspaceContents = backspaceLines.map(stripListMarker);
            var previousIndex = backspaceIndex - 1;
            var previousContent = backspaceContents[previousIndex].replace(/\s+$/, '');
            var currentContent = backspaceContents[backspaceIndex].replace(/^\s+/, '');
            var spacer = previousContent !== '' && currentContent !== '' ? ' ' : '';
            var caretOffset = previousContent.length + spacer.length;

            backspaceContents[previousIndex] = previousContent + spacer + currentContent;
            backspaceContents.splice(backspaceIndex, 1);
            writeNumberedContents(textarea, backspaceContents, previousIndex, caretOffset);
            return;
        }

        if (event.key === 'Delete') {
            var lineStart = lineStartAt(value, start);
            var lineEnd = value.indexOf('\n', start);

            if (lineEnd === -1 || start < lineEnd) {
                return;
            }

            event.preventDefault();
            var deleteIndex = lineIndexAt(value, start);
            var deleteLines = splitListLines(value);
            var deleteContents = deleteLines.map(stripListMarker);
            var leftContent = (deleteContents[deleteIndex] || '').replace(/\s+$/, '');
            var rightContent = (deleteContents[deleteIndex + 1] || '').replace(/^\s+/, '');
            var deleteSpacer = leftContent !== '' && rightContent !== '' ? ' ' : '';
            var deleteCaretOffset = leftContent.length + deleteSpacer.length;

            deleteContents[deleteIndex] = leftContent + deleteSpacer + rightContent;
            deleteContents.splice(deleteIndex + 1, 1);
            writeNumberedContents(textarea, deleteContents, deleteIndex, deleteCaretOffset);
        }
    }

    function initNumberedTextarea(textarea) {
        if (!textarea || textarea.dataset.numberedReady === '1') {
            return;
        }

        textarea.dataset.numberedReady = '1';
        textarea.value = formatNumberedValue(textarea.value);

        textarea.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' && event.key !== 'Backspace' && event.key !== 'Delete') {
                clampNumberedCaret(textarea);
                return;
            }

            handleNumberedKeydown(event);
        });

        textarea.addEventListener('input', function (event) {
            if (event && event.isComposing) {
                return;
            }
            normalizeNumberedInput(textarea);
        });

        textarea.addEventListener('compositionend', function () {
            normalizeNumberedInput(textarea);
        });

        textarea.addEventListener('keyup', function () {
            clampNumberedCaret(textarea);
        });

        textarea.addEventListener('focus', function () {
            clampNumberedCaret(textarea);
        });

        textarea.addEventListener('click', function () {
            window.setTimeout(function () {
                clampNumberedCaret(textarea);
            }, 0);
        });
    }

    var numberedTextareas = document.querySelectorAll('textarea[data-numbered-list]');
    for (var numberedIndex = 0; numberedIndex < numberedTextareas.length; numberedIndex++) {
        initNumberedTextarea(numberedTextareas[numberedIndex]);
    }

    var editModal = document.getElementById('editModal');
    var editBox = document.getElementById('editModalBox');

    if (!editModal || !editBox) {
        return;
    }

    window.openEditModal = function (data) {
        document.getElementById('edit_id').value = data.id;
        document.getElementById('edit_nama').value = data.nama;
        document.getElementById('edit_wakil').value = data.nama_wakil;
        document.getElementById('edit_visi').value = data.visi;
        document.getElementById('edit_misi').value = formatNumberedValue(data.misi || '');

        editModal.classList.remove('hidden');
        editModal.classList.add('flex');
        document.body.classList.add('modal-open');

        setTimeout(function () {
            editModal.classList.remove('opacity-0');
            editBox.classList.remove('scale-90');
            editBox.classList.add('scale-100');
        }, 10);
    };

    window.closeEditModal = function () {
        editModal.classList.add('opacity-0');
        editBox.classList.remove('scale-100');
        editBox.classList.add('scale-90');

        setTimeout(function () {
            editModal.classList.add('hidden');
            editModal.classList.remove('flex');
            document.body.classList.remove('modal-open');
        }, 300);
    };
})();
