(function (window, document) {
    'use strict';

    var MAX_HISTORY = 20;
    var shapeIcons = {
        line: '<svg viewBox="0 0 24 24"><path d="M5 19L19 5"></path></svg>',
        arrow: '<svg viewBox="0 0 24 24"><path d="M5 19L19 5M11 5h8v8"></path></svg>',
        rect: '<svg viewBox="0 0 24 24"><rect x="4" y="6" width="16" height="12" rx="1.5"></rect></svg>',
        circle: '<svg viewBox="0 0 24 24"><ellipse cx="12" cy="12" rx="8.5" ry="6"></ellipse></svg>'
    };

    function byId(id, root) {
        return (root || document).getElementById ? (root || document).getElementById(id) : document.getElementById(id);
    }

    function safeCallSaved(message, type) {
        if (typeof window.callSaved === 'function' && message) {
            window.callSaved(message, type || 1);
        }
    }

    function init(config) {
        var root = byId('paintitAppShell');
        if (!root || root.getAttribute('data-paintit-ready') === '1') {
            return;
        }
        root.setAttribute('data-paintit-ready', '1');

        var stage = byId('canvasStage');
        var bgCanvas = byId('bgCanvas');
        var drawCanvas = byId('drawCanvas');
        var bgCtx = bgCanvas.getContext('2d');
        var ctx = drawCanvas.getContext('2d', { willReadFrequently: true });

        var undoBtn = byId('undoBtn');
        var redoBtn = byId('redoBtn');
        var closeBtn = byId('closeBtn');
        var clearBtn = byId('clearBtn');
        var previewBtn = byId('previewBtn');
        var sendBtn = byId('sendBtn');
        var shapesPopover = byId('shapesPopover');
        var bgPopover = byId('bgPopover');
        var shapesNavIcon = byId('shapesNavIcon');
        var customColorInput = byId('customColorInput');
        var bgUploadInput = byId('bgUploadInput');
        var previewModal = byId('previewModal');
        var previewImg = byId('previewImg');
        var modalSendBtn = byId('modalSendBtn');
        var modalEditBtn = byId('modalEditBtn');
        var closeModal = byId('closeModal');
        var continueBtn = byId('continueBtn');
        var saveCloseBtn = byId('saveCloseBtn');
        var deleteCloseBtn = byId('deleteCloseBtn');
        var toastEl = byId('toast');

        if (!stage || !bgCanvas || !drawCanvas || !ctx || !bgCtx) {
            root.removeAttribute('data-paintit-ready');
            return;
        }

        var mode = Number(config && config.mode) === 2 ? 2 : 1;
        var target = mode === 2 ? String((config && config.target) || '') : '0';
        var userId = String((config && config.userId) || root.getAttribute('data-user-id') || '0');
        var safeTarget = target.replace(/[^0-9a-z_-]/gi, '_');
        var draftKey = 'paintit_draft_v3_' + userId + '_' + mode + '_' + (mode === 2 ? safeTarget : 'room');

        var currentTool = 'pen';
        var currentShape = 'line';
        var currentColor = '#E53935';
        var currentSize = 5;
        var bgState = { type: 'solid', value: '#FFFFFF' };
        var isDrawing = false;
        var drawingContextSaved = false;
        var startX = 0;
        var startY = 0;
        var lastX = 0;
        var lastY = 0;
        var shapeSnapshot = null;
        var history = [];
        var historyIndex = -1;
        var toastTimer = null;
        var resizeTimer = null;
        var bgRenderPromise = Promise.resolve();
        var sendPending = false;
        var initialized = false;

        Array.prototype.forEach.call(root.querySelectorAll('.paintit-context-label'), function (label) {
            label.textContent = mode === 2 ? 'رسالة خاصة' : 'إلى الغرفة';
        });
        var sendLabel = root.querySelector('.paintit-send-label');
        if (sendLabel) {
            sendLabel.textContent = mode === 2 ? 'إرسال الرسمة للخاص' : 'إرسال الرسمة';
        }

        function getDpr() {
            return Math.min(window.devicePixelRatio || 1, 2);
        }

        function showToast(message) {
            if (!toastEl) return;
            toastEl.textContent = message;
            toastEl.classList.remove('paintit-hidden');
            toastEl.style.animation = 'none';
            void toastEl.offsetWidth;
            toastEl.style.animation = '';
            window.clearTimeout(toastTimer);
            toastTimer = window.setTimeout(function () {
                toastEl.classList.add('paintit-hidden');
            }, 2200);
        }

        function saveDraft() {
            try {
                window.localStorage.setItem(draftKey, JSON.stringify({
                    version: 3,
                    drawing: drawCanvas.toDataURL('image/png'),
                    background: bgState
                }));
            } catch (e) {
                // Browser storage may be disabled or full; drawing and sending remain available.
            }
        }

        function updateHistoryButtons() {
            undoBtn.disabled = historyIndex <= 0;
            redoBtn.disabled = historyIndex < 0 || historyIndex >= history.length - 1;
        }

        function captureHistory() {
            try {
                var snapshot = ctx.getImageData(0, 0, drawCanvas.width, drawCanvas.height);
                if (historyIndex < history.length - 1) {
                    history = history.slice(0, historyIndex + 1);
                }
                history.push(snapshot);
                if (history.length > MAX_HISTORY) {
                    history.shift();
                }
                historyIndex = history.length - 1;
                updateHistoryButtons();
                saveDraft();
            } catch (e) {
                // Ignore snapshots if the browser cannot read the current canvas.
            }
        }

        function resetHistory() {
            history = [];
            historyIndex = -1;
            captureHistory();
        }

        function renderBackground() {
            var width = bgCanvas.width;
            var height = bgCanvas.height;
            var dpr = getDpr();
            bgCtx.clearRect(0, 0, width, height);

            if (bgState.type === 'solid') {
                bgCtx.fillStyle = bgState.value || '#FFFFFF';
                bgCtx.fillRect(0, 0, width, height);
                bgRenderPromise = Promise.resolve();
            } else if (bgState.type === 'grid') {
                bgCtx.fillStyle = '#FFFFFF';
                bgCtx.fillRect(0, 0, width, height);
                bgCtx.strokeStyle = '#E5E7EB';
                bgCtx.lineWidth = Math.max(1, dpr * 0.55);
                var gridStep = 24 * dpr;
                bgCtx.beginPath();
                for (var x = gridStep; x < width; x += gridStep) {
                    bgCtx.moveTo(x, 0);
                    bgCtx.lineTo(x, height);
                }
                for (var y = gridStep; y < height; y += gridStep) {
                    bgCtx.moveTo(0, y);
                    bgCtx.lineTo(width, y);
                }
                bgCtx.stroke();
                bgRenderPromise = Promise.resolve();
            } else if (bgState.type === 'dots') {
                bgCtx.fillStyle = '#FFFFFF';
                bgCtx.fillRect(0, 0, width, height);
                bgCtx.fillStyle = '#CBD5E1';
                var dotStep = 20 * dpr;
                var dotRadius = 1.3 * dpr;
                for (var dx = dotStep; dx < width; dx += dotStep) {
                    for (var dy = dotStep; dy < height; dy += dotStep) {
                        bgCtx.beginPath();
                        bgCtx.arc(dx, dy, dotRadius, 0, Math.PI * 2);
                        bgCtx.fill();
                    }
                }
                bgRenderPromise = Promise.resolve();
            } else if (bgState.type === 'image' && bgState.value) {
                bgCtx.fillStyle = '#FFFFFF';
                bgCtx.fillRect(0, 0, width, height);
                bgRenderPromise = new Promise(function (resolve) {
                    var image = new Image();
                    image.onload = function () {
                        var scale = Math.max(width / image.width, height / image.height);
                        var drawWidth = image.width * scale;
                        var drawHeight = image.height * scale;
                        bgCtx.drawImage(image, (width - drawWidth) / 2, (height - drawHeight) / 2, drawWidth, drawHeight);
                        resolve();
                    };
                    image.onerror = function () { resolve(); };
                    image.src = bgState.value;
                });
            } else {
                bgState = { type: 'solid', value: '#FFFFFF' };
                bgCtx.fillStyle = '#FFFFFF';
                bgCtx.fillRect(0, 0, width, height);
                bgRenderPromise = Promise.resolve();
            }
            return bgRenderPromise;
        }

        function resizeCanvases(preserve) {
            var rect = stage.getBoundingClientRect();
            if (!rect.width || !rect.height) return;
            var dpr = getDpr();
            var targetWidth = Math.max(1, Math.floor(rect.width * dpr));
            var targetHeight = Math.max(1, Math.floor(rect.height * dpr));
            if (drawCanvas.width === targetWidth && drawCanvas.height === targetHeight) return;

            var drawingBackup = null;
            if (preserve && drawCanvas.width > 0 && drawCanvas.height > 0) {
                drawingBackup = document.createElement('canvas');
                drawingBackup.width = drawCanvas.width;
                drawingBackup.height = drawCanvas.height;
                drawingBackup.getContext('2d').drawImage(drawCanvas, 0, 0);
            }

            bgCanvas.width = targetWidth;
            bgCanvas.height = targetHeight;
            drawCanvas.width = targetWidth;
            drawCanvas.height = targetHeight;
            bgRenderPromise = renderBackground();

            if (drawingBackup) {
                ctx.drawImage(drawingBackup, 0, 0, drawingBackup.width, drawingBackup.height, 0, 0, targetWidth, targetHeight);
            }
            if (initialized) resetHistory();
        }

        function restoreDraft() {
            var stored = null;
            try {
                stored = window.localStorage.getItem(draftKey);
            } catch (e) {}
            if (!stored) {
                resetHistory();
                return;
            }

            try {
                var draft = JSON.parse(stored);
                if (draft && draft.version === 3 && draft.background && typeof draft.background === 'object') {
                    bgState = draft.background;
                }
                bgRenderPromise = renderBackground();
                if (draft && typeof draft.drawing === 'string' && draft.drawing.indexOf('data:image/') === 0) {
                    var image = new Image();
                    image.onload = function () {
                        ctx.clearRect(0, 0, drawCanvas.width, drawCanvas.height);
                        ctx.drawImage(image, 0, 0, drawCanvas.width, drawCanvas.height);
                        resetHistory();
                    };
                    image.onerror = function () { resetHistory(); };
                    image.src = draft.drawing;
                } else {
                    resetHistory();
                }
            } catch (e) {
                resetHistory();
            }
        }

        function getPosition(event) {
            var rect = drawCanvas.getBoundingClientRect();
            return {
                x: (event.clientX - rect.left) * (drawCanvas.width / rect.width),
                y: (event.clientY - rect.top) * (drawCanvas.height / rect.height)
            };
        }

        function hexToUint32(hex) {
            var color = String(hex || '#000000').replace('#', '');
            var full = color.length === 3 ? color.split('').map(function (part) { return part + part; }).join('') : color;
            var red = parseInt(full.slice(0, 2), 16);
            var green = parseInt(full.slice(2, 4), 16);
            var blue = parseInt(full.slice(4, 6), 16);
            return ((255 << 24) | (blue << 16) | (green << 8) | red) >>> 0;
        }

        function floodFill(pointX, pointY, colorHex) {
            var width = drawCanvas.width;
            var height = drawCanvas.height;
            var startX = Math.floor(pointX);
            var startY = Math.floor(pointY);
            if (startX < 0 || startY < 0 || startX >= width || startY >= height) return;

            var imageData;
            try {
                imageData = ctx.getImageData(0, 0, width, height);
            } catch (e) {
                showToast('تعذر استخدام أداة التعبئة في هذا المتصفح');
                return;
            }
            var pixels = new Uint32Array(imageData.data.buffer);
            var targetColor = pixels[startY * width + startX];
            var fillColor = hexToUint32(colorHex);
            if (targetColor === fillColor) return;

            var targetR = targetColor & 255;
            var targetG = (targetColor >>> 8) & 255;
            var targetB = (targetColor >>> 16) & 255;
            var targetA = (targetColor >>> 24) & 255;
            var tolerance = 28;
            function matches(index) {
                var pixel = pixels[index];
                if (pixel === targetColor) return true;
                return Math.abs((pixel & 255) - targetR) <= tolerance &&
                    Math.abs(((pixel >>> 8) & 255) - targetG) <= tolerance &&
                    Math.abs(((pixel >>> 16) & 255) - targetB) <= tolerance &&
                    Math.abs(((pixel >>> 24) & 255) - targetA) <= tolerance;
            }

            var stack = [startX, startY];
            while (stack.length) {
                var y = stack.pop();
                var x = stack.pop();
                var index = y * width + x;
                while (x >= 0 && matches(index)) {
                    x--;
                    index--;
                }
                x++;
                index++;
                var spanUp = false;
                var spanDown = false;
                while (x < width && matches(index)) {
                    pixels[index] = fillColor;
                    if (y > 0) {
                        if (!spanUp && matches(index - width)) {
                            stack.push(x, y - 1);
                            spanUp = true;
                        } else if (spanUp && !matches(index - width)) {
                            spanUp = false;
                        }
                    }
                    if (y < height - 1) {
                        if (!spanDown && matches(index + width)) {
                            stack.push(x, y + 1);
                            spanDown = true;
                        } else if (spanDown && !matches(index + width)) {
                            spanDown = false;
                        }
                    }
                    x++;
                    index++;
                }
            }
            ctx.putImageData(imageData, 0, 0);
            captureHistory();
        }

        function drawShape(x1, y1, x2, y2) {
            var lineWidth = currentSize * getDpr();
            ctx.save();
            ctx.globalCompositeOperation = 'source-over';
            ctx.globalAlpha = 1;
            ctx.strokeStyle = currentColor;
            ctx.lineWidth = lineWidth;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.beginPath();

            if (currentShape === 'line') {
                ctx.moveTo(x1, y1);
                ctx.lineTo(x2, y2);
                ctx.stroke();
            } else if (currentShape === 'arrow') {
                ctx.moveTo(x1, y1);
                ctx.lineTo(x2, y2);
                ctx.stroke();
                var angle = Math.atan2(y2 - y1, x2 - x1);
                var head = Math.max(12 * getDpr(), lineWidth * 3.1);
                ctx.beginPath();
                ctx.moveTo(x2, y2);
                ctx.lineTo(x2 - head * Math.cos(angle - Math.PI / 6), y2 - head * Math.sin(angle - Math.PI / 6));
                ctx.moveTo(x2, y2);
                ctx.lineTo(x2 - head * Math.cos(angle + Math.PI / 6), y2 - head * Math.sin(angle + Math.PI / 6));
                ctx.stroke();
            } else if (currentShape === 'rect') {
                ctx.strokeRect(x1, y1, x2 - x1, y2 - y1);
            } else if (currentShape === 'circle') {
                ctx.ellipse((x1 + x2) / 2, (y1 + y2) / 2, Math.abs(x2 - x1) / 2, Math.abs(y2 - y1) / 2, 0, 0, Math.PI * 2);
                ctx.stroke();
            }
            ctx.restore();
        }

        function closePopovers() {
            shapesPopover.classList.add('paintit-hidden');
            bgPopover.classList.add('paintit-hidden');
        }

        function setActiveTool(tool) {
            currentTool = tool;
            Array.prototype.forEach.call(root.querySelectorAll('.paintit-tool-btn'), function (button) {
                button.classList.toggle('active', button.getAttribute('data-tool') === tool);
            });
        }

        function getCompositeDataUrl() {
            var output = document.createElement('canvas');
            output.width = drawCanvas.width;
            output.height = drawCanvas.height;
            var outputContext = output.getContext('2d');
            outputContext.drawImage(bgCanvas, 0, 0);
            outputContext.drawImage(drawCanvas, 0, 0);
            return output.toDataURL('image/png');
        }

        function setSendingState(isSending) {
            sendPending = isSending;
            sendBtn.disabled = isSending;
            modalSendBtn.disabled = isSending;
            sendBtn.classList.toggle('is-loading', isSending);
            modalSendBtn.classList.toggle('is-loading', isSending);
            sendBtn.textContent = isSending ? 'جارٍ الإرسال…' : (mode === 2 ? 'إرسال الرسمة للخاص' : 'إرسال الرسمة');
            if (!isSending) {
                // Restore the send icon after the text-only loading state.
                sendBtn.innerHTML = '<span class="paintit-send-label">' + (mode === 2 ? 'إرسال الرسمة للخاص' : 'إرسال الرسمة') + '</span><svg viewBox="0 0 24 24"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z"></path></svg>';
            }
        }

        function sendDrawing() {
            if (sendPending) return;
            if (mode === 2 && (!target || target === '0')) {
                showToast('حدد مستلم الرسالة الخاصة أولاً');
                return;
            }
            bgRenderPromise.then(function () {
                var imageData;
                try {
                    imageData = getCompositeDataUrl();
                } catch (e) {
                    showToast('تعذر تجهيز صورة الرسمة');
                    return;
                }

                setSendingState(true);
                if (!window.jQuery || typeof window.jQuery.ajax !== 'function') {
                    setSendingState(false);
                    showToast('تعذر الاتصال بخدمة الإرسال');
                    return;
                }
                window.jQuery.ajax({
                    url: (config && config.actionUrl) || 'addons/paintit/system/action.php',
                    type: 'POST',
                    cache: false,
                    dataType: 'json',
                    data: {
                        paint_image: imageData,
                        type: mode,
                        target: target,
                        token: (config && config.token) || window.utk
                    }
                }).done(function (response) {
                    var resultCode = response && typeof response === 'object' ? Number(response.code) : Number(response);
                    setSendingState(false);
                    if (resultCode === 1) {
                        try { window.localStorage.removeItem(draftKey); } catch (e) {}
                        safeCallSaved(window.system && window.system.saved ? window.system.saved : 'تم إرسال الرسمة بنجاح', 1);
                        if (typeof window.hideModal === 'function') window.hideModal();
                        else root.classList.add('paintit-hidden');
                    } else if (resultCode === 5) {
                        safeCallSaved(window.system && window.system.cannotUser ? window.system.cannotUser : 'لا يمكن إرسال الرسمة إلى هذا المستخدم', 3);
                    } else {
                        safeCallSaved(window.system && window.system.error ? window.system.error : 'تعذر إرسال الرسمة', 3);
                    }
                }).fail(function () {
                    setSendingState(false);
                    safeCallSaved(window.system && window.system.error ? window.system.error : 'تعذر إرسال الرسمة', 3);
                });
            });
        }

        // Pointer drawing supports mouse, pen and touch using one coordinate system.
        drawCanvas.addEventListener('pointerdown', function (event) {
            if (event.pointerType === 'mouse' && event.button !== 0) return;
            event.preventDefault();
            closePopovers();
            var point = getPosition(event);
            if (currentTool === 'fill') {
                floodFill(point.x, point.y, currentColor);
                return;
            }
            try { drawCanvas.setPointerCapture(event.pointerId); } catch (e) {}
            isDrawing = true;
            startX = lastX = point.x;
            startY = lastY = point.y;

            if (currentTool === 'shapes') {
                shapeSnapshot = ctx.getImageData(0, 0, drawCanvas.width, drawCanvas.height);
                return;
            }

            var lineWidth = currentSize * getDpr();
            ctx.save();
            drawingContextSaved = true;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            if (currentTool === 'eraser') {
                ctx.globalCompositeOperation = 'destination-out';
                ctx.strokeStyle = 'rgba(0,0,0,1)';
                ctx.globalAlpha = 1;
                ctx.lineWidth = lineWidth * 2.4;
            } else if (currentTool === 'highlighter') {
                ctx.globalCompositeOperation = 'source-over';
                ctx.strokeStyle = currentColor;
                ctx.globalAlpha = 0.35;
                ctx.lineWidth = lineWidth * 2.6;
            } else {
                ctx.globalCompositeOperation = 'source-over';
                ctx.strokeStyle = currentColor;
                ctx.globalAlpha = 1;
                ctx.lineWidth = lineWidth;
            }
            ctx.beginPath();
            ctx.moveTo(point.x, point.y);
            ctx.lineTo(point.x + 0.05, point.y + 0.05);
            ctx.stroke();
        });

        drawCanvas.addEventListener('pointermove', function (event) {
            if (!isDrawing) return;
            event.preventDefault();
            var point = getPosition(event);
            if (currentTool === 'shapes') {
                if (shapeSnapshot) ctx.putImageData(shapeSnapshot, 0, 0);
                drawShape(startX, startY, point.x, point.y);
                return;
            }
            var middleX = (lastX + point.x) / 2;
            var middleY = (lastY + point.y) / 2;
            ctx.quadraticCurveTo(lastX, lastY, middleX, middleY);
            ctx.stroke();
            lastX = point.x;
            lastY = point.y;
        });

        function finishStroke(event) {
            if (!isDrawing) return;
            isDrawing = false;
            if (drawingContextSaved) {
                ctx.restore();
                drawingContextSaved = false;
            }
            shapeSnapshot = null;
            if (event && event.pointerId !== undefined) {
                try {
                    if (drawCanvas.hasPointerCapture(event.pointerId)) drawCanvas.releasePointerCapture(event.pointerId);
                } catch (e) {}
            }
            captureHistory();
        }
        drawCanvas.addEventListener('pointerup', finishStroke);
        drawCanvas.addEventListener('pointercancel', finishStroke);
        drawCanvas.addEventListener('lostpointercapture', finishStroke);

        Array.prototype.forEach.call(root.querySelectorAll('.paintit-tool-btn'), function (button) {
            button.addEventListener('click', function () {
                var tool = button.getAttribute('data-tool');
                if (tool === 'background') {
                    shapesPopover.classList.add('paintit-hidden');
                    bgPopover.classList.toggle('paintit-hidden');
                    return;
                }
                if (tool === 'shapes') {
                    bgPopover.classList.add('paintit-hidden');
                    var shouldOpen = shapesPopover.classList.contains('paintit-hidden');
                    setActiveTool('shapes');
                    shapesPopover.classList.toggle('paintit-hidden', !shouldOpen);
                    return;
                }
                closePopovers();
                setActiveTool(tool);
            });
        });

        Array.prototype.forEach.call(root.querySelectorAll('.paintit-shape-opt'), function (option) {
            option.addEventListener('click', function () {
                currentShape = option.getAttribute('data-shape') || 'line';
                Array.prototype.forEach.call(root.querySelectorAll('.paintit-shape-opt'), function (item) {
                    item.classList.toggle('active', item === option);
                });
                shapesNavIcon.innerHTML = shapeIcons[currentShape] || shapeIcons.line;
                setActiveTool('shapes');
                shapesPopover.classList.add('paintit-hidden');
            });
        });

        Array.prototype.forEach.call(root.querySelectorAll('.paintit-bg-preset'), function (button) {
            button.addEventListener('click', function () {
                var spec = button.getAttribute('data-bg') || 'solid:#FFFFFF';
                if (spec.indexOf('solid:') === 0) {
                    bgState = { type: 'solid', value: spec.slice(6) };
                } else {
                    bgState = { type: spec, value: '' };
                }
                bgRenderPromise = renderBackground();
                bgRenderPromise.then(saveDraft);
                bgPopover.classList.add('paintit-hidden');
            });
        });

        bgUploadInput.addEventListener('change', function (event) {
            var file = event.target.files && event.target.files[0];
            if (!file) return;
            if (!file.type || file.type.indexOf('image/') !== 0) {
                showToast('اختر ملف صورة صالحًا');
                event.target.value = '';
                return;
            }
            var reader = new FileReader();
            reader.onload = function (loadEvent) {
                bgState = { type: 'image', value: loadEvent.target.result };
                bgRenderPromise = renderBackground();
                bgRenderPromise.then(saveDraft);
                bgPopover.classList.add('paintit-hidden');
            };
            reader.onerror = function () { showToast('تعذر قراءة الصورة'); };
            reader.readAsDataURL(file);
            event.target.value = '';
        });

        Array.prototype.forEach.call(root.querySelectorAll('.paintit-color-swatch[data-color]'), function (swatch) {
            swatch.addEventListener('click', function () {
                currentColor = swatch.getAttribute('data-color') || '#000000';
                Array.prototype.forEach.call(root.querySelectorAll('.paintit-color-swatch'), function (item) {
                    item.classList.remove('active');
                });
                swatch.classList.add('active');
                customColorInput.value = currentColor;
            });
        });
        customColorInput.addEventListener('input', function (event) {
            currentColor = event.target.value;
            Array.prototype.forEach.call(root.querySelectorAll('.paintit-color-swatch'), function (item) {
                item.classList.remove('active');
            });
            customColorInput.parentElement.classList.add('active');
        });

        Array.prototype.forEach.call(root.querySelectorAll('.paintit-size-btn'), function (button) {
            button.addEventListener('click', function () {
                currentSize = parseFloat(button.getAttribute('data-size')) || 5;
                Array.prototype.forEach.call(root.querySelectorAll('.paintit-size-btn'), function (item) {
                    item.classList.toggle('active', item === button);
                });
            });
        });

        undoBtn.addEventListener('click', function () {
            if (historyIndex > 0) {
                historyIndex--;
                ctx.putImageData(history[historyIndex], 0, 0);
                updateHistoryButtons();
                saveDraft();
            }
        });
        redoBtn.addEventListener('click', function () {
            if (historyIndex < history.length - 1) {
                historyIndex++;
                ctx.putImageData(history[historyIndex], 0, 0);
                updateHistoryButtons();
                saveDraft();
            }
        });

        clearBtn.addEventListener('click', function () {
            ctx.clearRect(0, 0, drawCanvas.width, drawCanvas.height);
            bgState = { type: 'solid', value: '#FFFFFF' };
            bgRenderPromise = renderBackground();
            resetHistory();
            showToast('تم مسح اللوحة');
        });

        previewBtn.addEventListener('click', function () {
            bgRenderPromise.then(function () {
                previewImg.src = getCompositeDataUrl();
                previewModal.classList.remove('paintit-hidden');
            });
        });
        modalEditBtn.addEventListener('click', function () {
            previewModal.classList.add('paintit-hidden');
        });
        previewModal.addEventListener('click', function (event) {
            if (event.target === previewModal) previewModal.classList.add('paintit-hidden');
        });

        sendBtn.addEventListener('click', sendDrawing);
        modalSendBtn.addEventListener('click', sendDrawing);

        closeBtn.addEventListener('click', function () {
            saveDraft();
            closeModal.classList.remove('paintit-hidden');
        });
        continueBtn.addEventListener('click', function () {
            closeModal.classList.add('paintit-hidden');
        });
        saveCloseBtn.addEventListener('click', function () {
            saveDraft();
            closeModal.classList.add('paintit-hidden');
            if (typeof window.hideModal === 'function') window.hideModal();
            else root.classList.add('paintit-hidden');
        });
        deleteCloseBtn.addEventListener('click', function () {
            try { window.localStorage.removeItem(draftKey); } catch (e) {}
            ctx.clearRect(0, 0, drawCanvas.width, drawCanvas.height);
            bgState = { type: 'solid', value: '#FFFFFF' };
            bgRenderPromise = renderBackground();
            resetHistory();
            closeModal.classList.add('paintit-hidden');
            if (typeof window.hideModal === 'function') window.hideModal();
            else root.classList.add('paintit-hidden');
        });
        closeModal.addEventListener('click', function (event) {
            if (event.target === closeModal) closeModal.classList.add('paintit-hidden');
        });

        resizeCanvases(false);
        initialized = true;
        restoreDraft();
        window.addEventListener('resize', function () {
            window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(function () {
                resizeCanvases(true);
            }, 140);
        });
    }

    window.PaintItEditor = { init: init };
})(window, document);
