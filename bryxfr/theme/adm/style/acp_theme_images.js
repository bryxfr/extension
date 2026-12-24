/**
 * Theme Editor: images of the workshop. The image editor and the new colours of the icons work in the
 * browser; the images they make are sent to the board, which checks them like an uploaded file.
 */
(function () {
	'use strict';

	/** Largest side given to an image that is too heavy or too large, in pixels. */
	var REDUCED_SIDE = 2560;

	/** Formats tried for an image made here, until one is light enough. */
	var FORMATS = [['image/png'], ['image/webp', 0.9], ['image/webp', 0.75], ['image/jpeg', 0.8]];

	var SAMPLES = 12;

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

	/** Applies the colours of the controls, and the transparent colour, to the pixels of a canvas. */
	function filterPixels(context, width, height, values) {
		var tint = values.tint ? rgbOf(values.tint_colour) : null;
		var key = values.transparent ? rgbOf(values.key) : null;

		if (!tint && !key && !values.hue && !values.saturation && !values.brightness) {
			return;
		}

		var data = context.getImageData(0, 0, width, height);
		var pixels = data.data;

		for (var i = 0; i < pixels.length; i += 4) {
			if (!pixels[i + 3]) {
				continue;
			}

			if (key && Math.abs(pixels[i] - key[0]) + Math.abs(pixels[i + 1] - key[1]) + Math.abs(pixels[i + 2] - key[2]) <= values.tolerance * 7.65) {
				pixels[i + 3] = 0;
				continue;
			}

			if (values.hue || values.saturation || values.brightness) {
				var hsl = toHsl(pixels[i] / 255, pixels[i + 1] / 255, pixels[i + 2] / 255);
				hsl[0] = (hsl[0] + values.hue / 360 + 1) % 1;
				hsl[1] = Math.min(1, Math.max(0, hsl[1] * (1 + values.saturation / 100)));
				hsl[2] = Math.min(1, Math.max(0, hsl[2] + values.brightness / 200));
				var rgb = toRgb(hsl[0], hsl[1], hsl[2]);
				pixels[i] = rgb[0] * 255;
				pixels[i + 1] = rgb[1] * 255;
				pixels[i + 2] = rgb[2] * 255;
			}

			if (tint) {
				for (var c = 0; c < 3; c++) {
					pixels[i + c] += (tint[c] - pixels[i + c]) * values.tint / 100;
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
			// Else the browser would refuse to give back an image of another site once drawn
			image.crossOrigin = 'anonymous';
			image.src = url;
		});
	}

	function newCanvas(width, height) {
		var canvas = document.createElement('canvas');
		canvas.width = width;
		canvas.height = height;
		return canvas;
	}

	/** Image of a canvas as a data address, in the first format that the board accepts for its weight. */
	function encode(canvas, bytes) {
		var data = '';

		FORMATS.some(function (format) {
			var made = canvas.toDataURL(format[0], format[1]);
			if (made.indexOf('data:' + format[0]) === 0) {
				data = made;
			}
			return data && data.length * 3 / 4 <= bytes;
		});

		return data;
	}

	/** Controls of a dialog: their values, and their return to the start. */
	function controlsOf(dialog) {
		var all = {};

		Array.prototype.forEach.call(dialog.querySelectorAll('[data-control]'), function (control) {
			all[control.getAttribute('data-control')] = control;
		});

		return {
			all: all,

			values: function () {
				var values = {};
				Object.keys(all).forEach(function (name) {
					var control = all[name];
					values[name] = control.type === 'checkbox' ? control.checked : (control.type === 'color' ? control.value : parseFloat(control.value) || 0);
				});
				return values;
			},

			reset: function () {
				Object.keys(all).forEach(function (name) {
					all[name].value = all[name].defaultValue;
					all[name].checked = all[name].defaultChecked;
				});
			}
		};
	}

	function show(element, text) {
		element.textContent = text;
		element.hidden = !text;
	}

	/** Dialog of a new image: a file of the computer, retouched or not, or the present image retouched. */
	function imageDialog() {
		var dialog = document.getElementById('bryxfr-theme-image');
		var controls = controlsOf(dialog);
		var canvas = dialog.querySelector('[data-canvas]');
		var input = dialog.querySelector('[data-file]');
		var use = dialog.querySelector('[data-use]');
		var original = dialog.querySelector('[data-original]');
		var warning = dialog.querySelector('[data-warning]');
		var error = dialog.querySelector('[data-error]');

		var options = {};
		var source = null;
		var size = [0, 0];
		var file = null;
		var retouched = false;

		/** Number of the last image asked for */
		var asked = 0;

		function draw() {
			var values = controls.values();
			var width = Math.max(1, Math.min(4000, Math.round(values.width)));
			var height = Math.max(1, Math.min(4000, Math.round(values.height)));
			var padding = Math.round(Math.min(width, height) * values.padding / 100);
			var radius = Math.min(width, height) * values.radius / 100;
			var context = canvas.getContext('2d');

			canvas.width = width;
			canvas.height = height;

			if (radius) {
				context.beginPath();
				context.moveTo(radius, 0);
				context.arcTo(width, 0, width, height, radius);
				context.arcTo(width, height, 0, height, radius);
				context.arcTo(0, height, 0, 0, radius);
				context.arcTo(0, 0, width, 0, radius);
				context.closePath();
				context.clip();
			}

			if (values.fill) {
				context.fillStyle = values.background;
				context.fillRect(0, 0, width, height);
			}

			// The source fits the frame inside the padding, then is zoomed and moved
			var inner = [width - 2 * padding, height - 2 * padding];
			var scale = Math.min(inner[0] / size[0], inner[1] / size[1]) * values.zoom / 100;
			var drawn = [size[0] * scale, size[1] * scale];
			var layer = newCanvas(width, height);
			var layerContext = layer.getContext('2d', { willReadFrequently: true });

			layerContext.drawImage(source, padding + (inner[0] - drawn[0]) / 2 + values.x / 100 * inner[0] / 2, padding + (inner[1] - drawn[1]) / 2 + values.y / 100 * inner[1] / 2, drawn[0], drawn[1]);
			filterPixels(layerContext, width, height, values);
			context.drawImage(layer, 0, 0);

			warn(width, height);
		}

		/** Warns when the image has not the proportions of the original, or is smaller. */
		function warn(width, height) {
			var ratio = options.width / options.height;
			var text = '';

			if (options.width && options.height && !options.free) {
				if (Math.abs(width / height - ratio) > 0.15 * ratio) {
					text = warning.getAttribute('data-ratio');
				} else if (width < options.width) {
					text = warning.getAttribute('data-small');
				}
			}
			show(warning, text);
		}

		function ready() {
			canvas.hidden = !source;
			dialog.querySelector('[data-none]').hidden = Boolean(source);
			dialog.querySelector('[data-controls]').hidden = !source;
			use.disabled = !source;
		}

		/** Starts from an image. One that is too large or too heavy is reduced; one shown at its own size takes the size of the original. */
		function start(image, chosen) {
			var limit = Math.min(options.max_side, REDUCED_SIDE);
			var scale = 1;

			source = image;
			file = chosen;
			size = [image.naturalWidth || options.width || 300, image.naturalHeight || options.height || 300];

			if (Math.max(size[0], size[1]) > options.max_side || (chosen && chosen.size > options.bytes)) {
				scale = Math.min(1, limit / Math.max(size[0], size[1]));
			}
			retouched = Boolean(chosen) && (scale < 1 || chosen.size > options.bytes || chosen.type === 'image/svg+xml');

			controls.reset();
			controls.all.width.value = Math.round(size[0] * scale);
			controls.all.height.value = Math.round(size[1] * scale);
			if (chosen && options.exact && chosen.type !== 'image/gif' && (size[0] !== options.width || size[1] !== options.height)) {
				controls.all.width.value = options.width;
				controls.all.height.value = options.height;
				retouched = true;
			}

			ready();
			draw();
		}

		/** Only the last image asked for counts: the present one may arrive after a file was chosen. */
		function load(url, chosen) {
			var number = ++asked;

			show(error, '');
			return loadImage(url).then(function (image) {
				if (number === asked) {
					start(image, chosen);
				}
			}, function () {
				if (number === asked) {
					show(error, chosen ? error.getAttribute('data-unreadable') : '');
				}
			});
		}

		input.addEventListener('change', function () {
			if (input.files.length) {
				load(URL.createObjectURL(input.files[0]), input.files[0]);
			}
		});

		dialog.querySelector('[data-controls]').addEventListener('input', function (event) {
			var control = event.target.getAttribute('data-control');
			var all = controls.all;

			if (all.ratio.checked && control === 'width') {
				all.height.value = Math.max(1, Math.round(all.width.value * size[1] / size[0]));
			} else if (all.ratio.checked && control === 'height') {
				all.width.value = Math.max(1, Math.round(all.height.value * size[0] / size[1]));
			}
			retouched = true;
			draw();
		});

		dialog.querySelector('[data-reset]').addEventListener('click', function () {
			start(source, file);
		});

		original.addEventListener('click', function () {
			dialog.close();
			options.restore();
		});

		use.addEventListener('click', function () {
			var fields = {};

			if (retouched) {
				fields['image_data[' + options.name + ']'] = encode(canvas, options.bytes);
			} else if (file) {
				fields.image = options.name;
				fields.image_file = file;
			} else {
				dialog.close();
				return;
			}

			use.disabled = true;
			options.use(fields).then(function () {
				dialog.close();
			}, function (reason) {
				show(error, reason.message);
			}).then(function () {
				use.disabled = false;
			});
		});

		/**
		 * name, label, current		image of the theme: its name, its label and its present address
		 * width, height, max_side	size of the original, and largest side
		 * free, exact				whether the size is free, or must be the one of the original
		 * bytes					largest weight
		 * custom					whether the image is not the original one
		 * use(fields), restore()	what to do with the new image, or to take the original back
		 */
		return function (opened) {
			options = opened;
			source = null;
			file = null;
			asked++;
			input.value = '';
			dialog.querySelector('[data-title]').textContent = options.label;
			dialog.querySelector('[data-controls]').open = false;
			original.hidden = !options.custom;
			show(warning, '');
			show(error, '');
			ready();
			dialog.showModal();

			if (options.current) {
				load(options.current, null);
			}
		};
	}

	/** Dialog that gives other colours to all the icons of a group, made again from their originals. */
	function recolourDialog() {
		var dialog = document.getElementById('bryxfr-theme-recolour');
		var controls = controlsOf(dialog);
		var samples = dialog.querySelector('[data-samples]');
		var use = dialog.querySelector('[data-use]');
		var error = dialog.querySelector('[data-error]');
		var options = {};
		var icons = [];

		function made(icon) {
			var canvas = newCanvas(icon.image.naturalWidth, icon.image.naturalHeight);
			var context = canvas.getContext('2d', { willReadFrequently: true });

			context.drawImage(icon.image, 0, 0);
			filterPixels(context, canvas.width, canvas.height, controls.values());
			return canvas;
		}

		function draw() {
			samples.textContent = '';
			icons.slice(0, SAMPLES).forEach(function (icon) {
				samples.appendChild(made(icon));
			});
		}

		dialog.querySelector('[data-controls]').addEventListener('input', draw);

		use.addEventListener('click', function () {
			var fields = {};

			icons.forEach(function (icon) {
				fields['image_data[' + icon.name + ']'] = encode(made(icon), options.bytes);
			});

			use.disabled = true;
			options.use(fields).then(function () {
				dialog.close();
			}, function (reason) {
				show(error, reason.message);
			}).then(function () {
				use.disabled = false;
			});
		});

		/** icons: list of name and address of the original; colour: the one proposed; bytes, use(fields): as above. */
		return function (opened) {
			options = opened;
			icons = [];
			controls.reset();
			controls.all.tint_colour.value = options.colour;
			show(error, '');
			samples.textContent = '';
			use.disabled = true;
			dialog.showModal();

			Promise.all(options.icons.map(function (icon) {
				return loadImage(icon.original).then(function (image) {
					return { name: icon.name, image: image };
				});
			})).then(function (loaded) {
				// The dialog may have been opened again for another group
				if (options === opened) {
					icons = loaded;
					use.disabled = false;
					draw();
				}
			});
		};
	}

	window.bryxfrThemeImages = {
		image: imageDialog(),
		recolour: recolourDialog()
	};
})();
