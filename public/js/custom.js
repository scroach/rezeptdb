$(function () {
	$('.ui.dropdown').dropdown();

	$('.menu .ui.dropdown').dropdown({on: 'hover'});

	$('#toggle-sidebar-button').click(function () {
		$('.ui.sidebar').sidebar('toggle');
	});

	if ($('#gallery').length) {
		$("#gallery").unitegallery({
			gallery_theme: "compact",
			theme_panel_position: "right"
		});
	}

	initIngredientChecklist();

	function initIngredientChecklist() {
		const $ingredientList = $('#recipe-ingredients');
		if (!$ingredientList.length) {
			return;
		}

		const storagePrefix = 'rezeptdb.ingredients.' + $ingredientList.data('recipe-id') + '.';

		function read(key) {
			try {
				return window.localStorage.getItem(key);
			} catch (e) {
				return null;
			}
		}

		function write(key, value) {
			try {
				if (value) {
					window.localStorage.setItem(key, '1');
				} else {
					window.localStorage.removeItem(key);
				}
			} catch (e) {
				// localStorage may be unavailable (e.g. private browsing).
			}
		}

		$ingredientList.find('.ingredient-checkbox').each(function (index) {
			const key = storagePrefix + index;
			this.checked = read(key) === '1';
			$(this).on('change', function () {
				write(key, this.checked);
			});
		});

		$('#reset-ingredients').on('click', function () {
			$ingredientList.find('.ingredient-checkbox').each(function (index) {
				this.checked = false;
				write(storagePrefix + index, false);
			});
		});
	}
});
