/**
 * Theme Editor: images tab. The image editor works in the browser; the image it makes is sent
 * with the form and checked by the board like an uploaded file.
 */
(function () {
	'use strict';

	var live = window.bryxfrThemeLive;

	/** Hue, saturation and lightness of red, green and blue from 0 to 1. */
	function toHsl(r, g, b) {
		var max = Math.max(r, g, b);
		var min = Math.min(r, g, b);
		var l = (max + min) / 2;
		var h = 0;
		var s = 0;

		if (max !== min) {
			var d = max - min;
			s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
			if (max === r) {
				h = (g - b) / d + (g < b ? 6 : 0);
			} else if (max === g) {
				h = (b - r) / d + 2;
			} else {
				h = (r - g) / d + 4;
			}
			h /= 6;
		}

		return [h, s, l];
	}

	function toRgb(h, s, l) {
		if (!s) {
			return [l, l, l];
		}

		function hue(p, q, t) {
			t = t < 0 ? t + 1 : (t > 1 ? t - 1 : t);
			if (t < 1 / 6) {
				return p + (q - p) * 6 * t;
			}
			if (t < 1 / 2) {
				return q;
			}
			return t < 2 / 3 ? p + (q - p) * (2 / 3 - t) * 6 : p;
		}

		var q = l < 0.5 ? l * (1 + s) : l + s - l * s;
		var p = 2 * l - q;

		return [hue(p, q, h + 1 / 3), hue(p, q, h), hue(p, q, h - 1 / 3)];
	}

	function rgbOf(hex) {
		var value = parseInt(hex.slice(1), 16);
		return [value >> 16 & 255, value >> 8 & 255, value & 255];
	}

	/** Colour filters of a dialog: hue, saturation, brightness and tint. */
	function readFilters(root) {
		var filters = {};
		Array.prototype.forEach.call(root.querySelectorAll('[data-filter]'), function (input) {
			filters[input.getAttribute('data-filter')] = input.type === 'range' ? parseFloat(input.value) : input.value;
		});
		return filters;
	}

	/** Applies the colour filters and the transparent colour to the pixels of a canvas. */
	function filterPixels(context, width, height, filters, key) {
		if (!width || !height) {
			return;
		}

		var tint = filters.tint ? rgbOf(filters.tint_colour) : null;
		var keyRgb = key ? rgbOf(key.colour) : null;
		var data = context.getImageData(0, 0, width, height);
		var pixels = data.data;

		for (var i = 0; i < pixels.length; i += 4) {
			if (!pixels[i + 3]) {
				continue;
			}

			if (keyRgb && Math.abs(pixels[i] - keyRgb[0]) + Math.abs(pixels[i + 1] - keyRgb[1]) + Math.abs(pixels[i + 2] - keyRgb[2]) <= key.tolerance * 7.65) {
				pixels[i + 3] = 0;
				continue;
			}

			if (filters.hue || filters.saturation || filters.brightness) {
				var hsl = toHsl(pixels[i] / 255, pixels[i + 1] / 255, pixels[i + 2] / 255);
				hsl[0] = (hsl[0] + filters.hue / 360 + 1) % 1;
				hsl[1] = Math.min(1, Math.max(0, hsl[1] * (1 + filters.saturation / 100)));
				hsl[2] = Math.min(1, Math.max(0, hsl[2] + filters.brightness / 200));
				var rgb = toRgb(hsl[0], hsl[1], hsl[2]);
				pixels[i] = rgb[0] * 255;
				pixels[i + 1] = rgb[1] * 255;
				pixels[i + 2] = rgb[2] * 255;
			}

			if (tint) {
				for (var c = 0; c < 3; c++) {
					pixels[i + c] += (tint[c] - pixels[i + c]) * filters.tint / 100;
				}
			}
		}

		context.putImageData(data, 0, 0);
	}

	function loadImage(url) {
		return new Promise(function (resolve, reject) {
			var image = new Image();
			image.onload = function () {
				resolve(image);
			};
			image.onerror = reject;
			image.src = url;
		});
	}

	/** Size of an image, also for an SVG without one. */
	function naturalSize(image, width, height) {
		return [image.naturalWidth || width || 100, image.naturalHeight || height || 100];
	}

	/** Image editor of one image. */
	function startEditor() {
		var form = document.getElementById('bryxfr_theme_image');
		var dialog = document.getElementById('bryxfr-theme-editor');
		if (!form) {
			return;
		}

		var name = form.getAttribute('data-image');
		var width = parseInt(form.getAttribute('data-width'), 10) || 0;
		var height = parseInt(form.getAttribute('data-height'), 10) || 0;
		var free = form.getAttribute('data-free') === '1';
		var targets = JSON.parse(form.getAttribute('data-targets') || '[]');
		var result = form.querySelector('[data-image-result]');
		var edited = form.querySelector('[data-image-edited]');
		var warning = form.querySelector('[data-image-warning]');
		var file = form.querySelector('#image_file');
		var url = form.querySelector('#image_url');

		/** Shows a new image in the form and in the live preview. */
		function show(source, imageWidth, imageHeight) {
			result.src = source;
			warning.textContent = '';

			if (width && height && imageWidth && imageHeight) {
				if (Math.abs(imageWidth / imageHeight - width / height) > 0.15 * width / height) {
					warning.textContent = warning.getAttribute('data-ratio');
				} else if (imageWidth < width || imageHeight < height) {
					warning.textContent = warning.getAttribute('data-small');
				}
			}

			if (live) {
				var css = '';
				targets.forEach(function (target) {
					css += target.media.map(function (media) {
						return media + ' { ';
					}).join('') + target.selector + ' { background-image: url("' + source.replace(/"/g, '\\"') + '"); }' + target.media.map(function () {
						return ' }';
					}).join('') + '\n';
				});

				if (name === 'images/site_logo.svg' && imageWidth && imageHeight) {
					var logoHeight = Math.min(imageHeight, 150);
					css += '.site_logo { width: ' + Math.round(imageWidth * logoHeight / imageHeight) + 'px; height: ' + logoHeight + 'px; background-size: contain; background-position: left center; }\n';
				}
				if (name === '@background') {
					css += 'html, body { background-image: url("' + source.replace(/"/g, '\\"') + '"); background-size: cover; background-position: center; background-attachment: fixed; }\n';
				}

				live.css('image', css);
				live.image(name, source);
			}
		}

		file.addEventListener('change', function () {
			if (file.files.length) {
				edited.value = '';
				url.value = '';
				var source = URL.createObjectURL(file.files[0]);
				loadImage(source).then(function (image) {
					show(source, image.naturalWidth, image.naturalHeight);
				});
			}
		});

		url.addEventListener('change', function () {
			if (/^https:\/\//.test(url.value.trim())) {
				edited.value = '';
				file.value = '';
				loadImage(url.value.trim()).then(function (image) {
					show(url.value.trim(), image.naturalWidth, image.naturalHeight);
				}, function () {
					show(url.value.trim(), 0, 0);
				});
			}
		});

		if (!dialog || typeof dialog.showModal !== 'function' || !window.HTMLCanvasElement) {
			form.querySelector('[data-editor-open]').disabled = true;
			return;
		}

		var canvas = dialog.querySelector('[data-editor-canvas]');
		var context = canvas.getContext('2d');
		var controls = {};
		var source = null;
		var sourceSize = [0, 0];

		Array.prototype.forEach.call(dialog.querySelectorAll('[data-editor-control]'), function (control) {
			controls[control.getAttribute('data-editor-control')] = control;
		});

		function setSize(w, h) {
			controls.width.value = Math.max(1, Math.round(w));
			controls.height.value = Math.max(1, Math.round(h));
		}

		function load(url) {
			return loadImage(url).then(function (image) {
				source = image;
				sourceSize = naturalSize(image, width, height);
				if (free || !width || !height) {
					setSize(sourceSize[0], sourceSize[1]);
				} else {
					setSize(width, height);
				}
				draw();
			});
		}

		function draw() {
			if (!source) {
				return;
			}

			var w = parseInt(controls.width.value, 10) || 1;
			var h = parseInt(controls.height.value, 10) || 1;
			var padding = Math.round(Math.min(w, h) * parseFloat(controls.padding.value) / 100);
			var radius = Math.min(w, h) * parseFloat(controls.radius.value) / 100;
			var zoom = parseFloat(controls.zoom.value) / 100;

			canvas.width = w;
			canvas.height = h;
			context.clearRect(0, 0, w, h);
			context.save();

			if (radius) {
				context.beginPath();
				context.moveTo(radius, 0);
				context.arcTo(w, 0, w, h, radius);
				context.arcTo(w, h, 0, h, radius);
				context.arcTo(0, h, 0, 0, radius);
				context.arcTo(0, 0, w, 0, radius);
				context.closePath();
				context.clip();
			}

			if (controls.fill.checked) {
				context.fillStyle = controls.background.value;
				context.fillRect(0, 0, w, h);
			}

			// The source fits the frame inside the padding, then is zoomed and moved
			var inner = [w - 2 * padding, h - 2 * padding];
			var scale = Math.min(inner[0] / sourceSize[0], inner[1] / sourceSize[1]) * zoom;
			var drawn = [sourceSize[0] * scale, sourceSize[1] * scale];
			var x = padding + (inner[0] - drawn[0]) / 2 + parseFloat(controls.x.value) / 100 * inner[0] / 2;
			var y = padding + (inner[1] - drawn[1]) / 2 + parseFloat(controls.y.value) / 100 * inner[1] / 2;

			var layer = document.createElement('canvas');
			layer.width = w;
			layer.height = h;
			var layerContext = layer.getContext('2d');
			layerContext.drawImage(source, x, y, drawn[0], drawn[1]);
			filterPixels(layerContext, w, h, readFilters(dialog), controls.transparent.checked ? { colour: controls.key.value, tolerance: parseFloat(controls.tolerance.value) } : null);

			context.drawImage(layer, 0, 0);
			context.restore();
		}

		form.querySelector('[data-editor-open]').addEventListener('click', function () {
			dialog.showModal();
			load(result.getAttribute('src'));
		});

		dialog.querySelector('[data-editor-source]').addEventListener('change', function (event) {
			if (event.target.files.length) {
				load(URL.createObjectURL(event.target.files[0]));
			}
		});

		dialog.addEventListener('input', function (event) {
			var control = event.target.getAttribute('data-editor-control');
			if (controls.ratio.checked && sourceSize[0] && (control === 'width' || control === 'height')) {
				var ratio = sourceSize[0] / sourceSize[1];
				if (control === 'width') {
					controls.height.value = Math.max(1, Math.round(controls.width.value / ratio));
				} else {
					controls.width.value = Math.max(1, Math.round(controls.height.value * ratio));
				}
			}
			draw();
		});

		dialog.querySelector('[data-editor-reset]').addEventListener('click', function () {
			Array.prototype.forEach.call(dialog.querySelectorAll('input[type="range"]'), function (range) {
				range.value = range.defaultValue;
			});
			controls.fill.checked = false;
			controls.transparent.checked = false;
			load(result.getAttribute('src'));
		});

		dialog.querySelector('[data-editor-apply]').addEventListener('click', function () {
			var data = canvas.toDataURL('image/png');
			edited.value = data;
			file.value = '';
			url.value = '';
			show(data, canvas.width, canvas.height);
			dialog.close();
		});
	}

	/** Recolouring of all the icons of a group from their original, saved as a draft. */
	function startRecolour() {
		var form = document.getElementById('bryxfr_theme_images');
		var dialog = document.getElementById('bryxfr-theme-recolour');
		if (!form || !dialog || typeof dialog.showModal !== 'function') {
			Array.prototype.forEach.call(document.querySelectorAll('[data-recolour]'), function (button) {
				button.disabled = true;
			});
			return;
		}

		var group = '';
		var sample = dialog.querySelector('[data-recolour-sample]');
		var status = dialog.querySelector('[data-recolour-status]');

		function rows() {
			return Array.prototype.filter.call(form.querySelectorAll('tr[data-group]'), function (row) {
				return row.getAttribute('data-group') === group && row.getAttribute('data-source');
			});
		}

		function recolour(row) {
			return loadImage(row.getAttribute('data-source')).then(function (image) {
				var size = naturalSize(image, parseInt(row.getAttribute('data-width'), 10), parseInt(row.getAttribute('data-height'), 10));
				var canvas = document.createElement('canvas');
				canvas.width = size[0];
				canvas.height = size[1];
				var context = canvas.getContext('2d');
				context.drawImage(image, 0, 0, size[0], size[1]);
				filterPixels(context, size[0], size[1], readFilters(dialog), null);
				return canvas;
			});
		}

		function preview() {
			sample.textContent = '';
			rows().slice(0, 8).forEach(function (row) {
				recolour(row).then(function (canvas) {
					sample.appendChild(canvas);
				});
			});
		}

		Array.prototype.forEach.call(document.querySelectorAll('[data-recolour]'), function (button) {
			button.addEventListener('click', function () {
				group = button.getAttribute('data-recolour');
				status.textContent = '';
				dialog.showModal();
				preview();
			});
		});

		dialog.addEventListener('change', preview);

		dialog.querySelector('[data-recolour-apply]').addEventListener('click', function (event) {
			event.target.disabled = true;
			status.textContent = status.getAttribute('data-working');

			Promise.all(rows().map(function (row) {
				return recolour(row).then(function (canvas) {
					var input = document.createElement('input');
					input.type = 'hidden';
					input.name = 'image_data[' + row.getAttribute('data-image') + ']';
					input.value = canvas.toDataURL('image/png');
					form.appendChild(input);
				});
			})).then(function () {
				var operation = document.createElement('input');
				operation.type = 'hidden';
				operation.name = 'operation';
				operation.value = 'group';
				form.appendChild(operation);
				form.submit();
			});
		});
	}

	function start() {
		startEditor();
		startRecolour();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
