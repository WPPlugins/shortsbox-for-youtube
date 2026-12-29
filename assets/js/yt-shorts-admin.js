/**
 * YouTube Shorts Showcase - Modern SaaS Admin Script
 * Interactive Visual Builder, Tabs, Color Picker Sync, and Quick Copy
 */

jQuery(document).ready(function ($) {
	'use strict';

	/* ----------------------------------------------------
	 * Helper: Extract YouTube ID
	 * ---------------------------------------------------- */
	function extractVideoId(input) {
		if (!input) return '';
		input = $.trim(input);

		if (/^[a-zA-Z0-9_-]{11}$/.test(input)) {
			return input;
		}

		var match = input.match(/(?:shorts\/|v\/|watch\?v=|youtu\.be\/|embed\/)([a-zA-Z0-9_-]{11})/i);
		return match ? match[1] : '';
	}

	/* ----------------------------------------------------
	 * 1. Meta Box: Video URL & Live Preview (Post Edit Screen)
	 * ---------------------------------------------------- */
	var $urlInput = $('#shortsbox_short_url');
	var $idInput = $('#shortsbox_short_video_id');
	var $idStatus = $('#shortsbox_id_status');
	var $previewPlayer = $('#yt_preview_player_wrap');
	var $previewTitle = $('#yt_preview_title');
	var $singleShortcode = $('#yt_single_shortcode');
	var $fetchBtn = $('#yt_fetch_details_btn');

	function updateVideoPreview(videoId) {
		if (videoId) {
			$idInput.val(videoId);
			$idStatus.html('<span class="dashicons dashicons-yes"></span> Valid ID: ' + videoId);
			$previewPlayer.html(
				'<iframe src="https://www.youtube.com/embed/' + encodeURIComponent(videoId) + '?rel=0&modestbranding=1" frameborder="0" allowfullscreen></iframe>'
			);
			if ($singleShortcode.length) {
				$singleShortcode.val('[shortsbox_shorts ids="' + videoId + '"]');
			}
		} else {
			$idInput.val('');
			$idStatus.text('');
			$previewPlayer.html(
				'<div class="yt-preview-placeholder"><span class="dashicons dashicons-video-alt3"></span><p>Enter a YouTube Short link to preview video</p></div>'
			);
			if ($singleShortcode.length) {
				$singleShortcode.val('[shortsbox_shorts]');
			}
		}
	}

	if ($urlInput.length) {
		$urlInput.on('input change', function () {
			var val = $(this).val();
			var videoId = extractVideoId(val);
			updateVideoPreview(videoId);
		});
	}

	// Auto-Fetch info button via oEmbed
	if ($fetchBtn.length) {
		$fetchBtn.on('click', function (e) {
			e.preventDefault();
			var val = $urlInput.val();
			var videoId = extractVideoId(val);

			if (!videoId) {
				alert('Please enter a valid YouTube Short URL or Video ID first.');
				$urlInput.focus();
				return;
			}

			var originalBtnText = $fetchBtn.html();
			$fetchBtn.prop('disabled', true).html('<span class="spinner is-active" style="float:none; margin:0 5px 0 0;"></span> ' + (window.ytShortsAdmin && ytShortsAdmin.i18n ? ytShortsAdmin.i18n.fetching : 'Fetching...'));

			$.ajax({
				url: window.ytShortsAdmin ? ytShortsAdmin.ajaxUrl : ajaxurl,
				type: 'POST',
				data: {
					action: 'shortsbox_fetch_oembed',
					nonce: window.ytShortsAdmin ? ytShortsAdmin.nonce : '',
					url: videoId
				},
				success: function (res) {
					$fetchBtn.prop('disabled', false).html(originalBtnText);
					if (res.success && res.data) {
						var data = res.data;
						if (data.video_id) {
							updateVideoPreview(data.video_id);
						}
						// If title is empty, set title
						var $titleInput = $('#title');
						if ($titleInput.length && (!$titleInput.val() || $titleInput.val() === 'Auto Draft')) {
							if (data.title) {
								$titleInput.val(data.title).trigger('change');
								if ($previewTitle.length) {
									$previewTitle.text(data.title);
								}
							}
						}
						// Channel title
						var $channelInput = $('#shortsbox_short_channel_title');
						if ($channelInput.length && data.author_name && !$channelInput.val()) {
							$channelInput.val(data.author_name);
						}
					} else {
						alert(res.data && res.data.message ? res.data.message : (window.ytShortsAdmin && ytShortsAdmin.i18n ? ytShortsAdmin.i18n.fetchFailed : 'Could not fetch details.'));
					}
				},
				error: function () {
					$fetchBtn.prop('disabled', false).html(originalBtnText);
					alert(window.ytShortsAdmin && ytShortsAdmin.i18n ? ytShortsAdmin.i18n.fetchFailed : 'Server error.');
				}
			});
		});
	}

	// Update live preview title on typing in post title
	$('#title').on('input change', function () {
		if ($previewTitle.length) {
			$previewTitle.text($(this).val() || 'Short title will appear here');
		}
	});

	// Custom Thumbnail Media Uploader
	var thumbFrame;
	$('#yt_upload_thumb_btn').on('click', function (e) {
		e.preventDefault();
		if (thumbFrame) {
			thumbFrame.open();
			return;
		}

		if (typeof wp !== 'undefined' && wp.media) {
			thumbFrame = wp.media({
				title: 'Select or Upload Thumbnail Image',
				button: { text: 'Use this image' },
				multiple: false
			});

			thumbFrame.on('select', function () {
				var attachment = thumbFrame.state().get('selection').first().toJSON();
				$('#shortsbox_short_custom_thumb').val(attachment.url);
			});

			thumbFrame.open();
		}
	});

	/* ----------------------------------------------------
	 * 2. Admin Navigation Tabs
	 * ---------------------------------------------------- */
	$(document).on('click', '.yt-nav-tab', function (e) {
		e.preventDefault();
		var targetId = $(this).attr('data-tab') || $(this).data('tab');
		if (!targetId) return;

		var targetSelector = targetId.charAt(0) === '#' ? targetId : '#yt-tab-' + targetId;

		$('.yt-nav-tab').removeClass('active');
		$(this).addClass('active');

		$('.yt-tab-panel').removeClass('active').hide();
		$(targetSelector).addClass('active').show();
	});

	/* ----------------------------------------------------
	 * 3. Visual Shortcode Generator (Settings Page)
	 * ---------------------------------------------------- */
	var $genChannel = $('#yt_gen_channel');
	var $genTitle = $('#yt_gen_title');
	var $genTitleLink = $('#yt_gen_title_link');
	var $genTitleAction = $('#yt_gen_title_action');
	var $genDotsColor = $('#yt_gen_dots_color');
	var $genDotsColorText = $('#yt_gen_dots_color_text');
	var $genCols = $('#yt_gen_columns');
	var $genLayout = $('#yt_gen_layout');
	var $genFilter = $('#yt_gen_filter');
	var $genDefaultFilter = $('#yt_gen_default_filter');
	var $genLimit = $('#yt_gen_limit');
	var $genGap = $('#yt_gen_gap');
	var $genTheme = $('#yt_gen_theme');
	var $genInfinite = $('#yt_gen_infinite');
	var $genIndicator = $('#yt_gen_indicator');
	var $genCategory = $('#yt_gen_category');
	var $genIds = $('#yt_gen_ids');
	var $generatedCode = $('#yt_generated_code');
	var $copyBtn = $('#yt_copy_shortcode_btn');
	var $copyToast = $('#yt_copy_toast');

	// Summary badge elements
	var $sumSource = $('#yt_sum_source');
	var $sumLayout = $('#yt_sum_layout');
	var $sumTheme = $('#yt_sum_theme');

	/* --- Visual Card Click Handlers (Layout, Theme, Indicator) --- */
	$('.yt-visual-cards').on('click', '.yt-visual-card', function () {
		var $card = $(this);
		var $group = $card.closest('.yt-visual-cards');
		var targetSelector = $group.data('target');
		var value = $card.data('value');

		$group.find('.yt-visual-card').removeClass('active');
		$card.addClass('active');

		if (targetSelector) {
			var $targetInput = $(targetSelector);
			if ($targetInput.length) {
				$targetInput.val(value).trigger('change');
			}
		}
	});

	/* --- Columns Pill Buttons --- */
	$('.yt-pill-group').on('click', '.yt-pill-btn', function () {
		var $btn = $(this);
		var $group = $btn.closest('.yt-pill-group');
		var targetSelector = $group.data('target');
		var value = $btn.data('value');

		$group.find('.yt-pill-btn').removeClass('active');
		$btn.addClass('active');

		if (targetSelector) {
			var $targetInput = $(targetSelector);
			if ($targetInput.length) {
				$targetInput.val(value).trigger('change');
			}
		}
	});

	/* --- Suggestion Chips (@WordPress, @YouTube, @Google) --- */
	$('.yt-chip-btn').on('click', function () {
		var channel = $(this).data('channel');
		if (channel && $genChannel.length) {
			$genChannel.val(channel).trigger('input');
			$genChannel.focus();
		}
	});

	/* --- Color Picker & Presets Sync --- */
	if ($genDotsColor.length && $genDotsColorText.length) {
		$genDotsColor.on('input change', function () {
			var hex = $(this).val();
			$genDotsColorText.val(hex);
			syncColorSwatches(hex);
		});

		$genDotsColorText.on('input change', function () {
			var val = $(this).val();
			if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
				$genDotsColor.val(val);
				syncColorSwatches(val);
			}
		});
	}

	function syncColorSwatches(hex) {
		if (!hex) return;
		hex = hex.toLowerCase();
		$('.yt-swatch-btn').each(function () {
			var swatchColor = ($(this).data('color') || '').toLowerCase();
			if (swatchColor === hex) {
				$(this).addClass('active');
			} else {
				$(this).removeClass('active');
			}
		});
	}

	$('.yt-swatch-btn').on('click', function () {
		var color = $(this).data('color');
		if (color) {
			if ($genDotsColor.length) $genDotsColor.val(color);
			if ($genDotsColorText.length) $genDotsColorText.val(color);
			$('.yt-swatch-btn').removeClass('active');
			$(this).addClass('active');
			if ($genDotsColor.length) {
				$genDotsColor.trigger('change');
			}
		}
	});

	/* --- Contextual Step 5 Visibility (Carousel vs Grid) --- */
	function toggleCarouselStep() {
		var layout = $genLayout.length ? $genLayout.val() : 'grid';
		var $stepCard = $('#yt_step_carousel_card');
		if (layout === 'carousel') {
			$stepCard.slideDown(200);
		} else {
			$stepCard.slideUp(200);
		}
	}

	/* --- Update Live Configuration Summary Badges --- */
	function updateSummaryBadges() {
		if ($sumSource.length) {
			var channel = $.trim($genChannel.val());
			var ids = $.trim($genIds.val());
			if (ids) {
				$sumSource.html('Source: <strong>Specific IDs (' + ids.split(',').length + ')</strong>');
			} else if (channel) {
				$sumSource.html('Source: <strong>' + channel + '</strong>');
			} else {
				$sumSource.html('Source: <strong>Dashboard Shorts</strong>');
			}
		}

		if ($sumLayout.length) {
			var layout = $genLayout.val() === 'carousel' ? 'Carousel' : 'Grid';
			var cols = $genCols.val() || '5';
			$sumLayout.html('Layout: <strong>' + layout + ' (' + cols + ' Cols)</strong>');
		}

		if ($sumTheme.length) {
			var theme = $genTheme.val() === 'dark' ? 'Dark' : 'Light';
			$sumTheme.html('Theme: <strong>' + theme + '</strong>');
		}
	}

	/* --- Master Shortcode String Generator --- */
	function updateGeneratedShortcode() {
		if (!$generatedCode.length) return;

		var atts = [];

		var channel = $.trim($genChannel.length ? $genChannel.val() : '');
		if (channel) {
			atts.push('channel="' + channel + '"');
		}

		var title = $.trim($genTitle.length ? $genTitle.val() : '');
		if (title) {
			atts.push('title="' + title + '"');
			var titleLink = $genTitleLink.length ? $genTitleLink.val() : 'channel';
			if (titleLink && titleLink !== 'channel') {
				atts.push('title_link="' + titleLink + '"');
			}
		}

		var titleAction = $genTitleAction.length ? $genTitleAction.val() : 'modal';
		if (titleAction && titleAction !== 'modal') {
			atts.push('title_action="' + titleAction + '"');
		}

		var ids = $.trim($genIds.length ? $genIds.val() : '');
		if (ids) {
			atts.push('ids="' + ids + '"');
		}

		var cols = $genCols.length ? $genCols.val() : '5';
		if (cols && cols !== '5') {
			atts.push('columns="' + cols + '"');
		}

		var layout = $genLayout.length ? $genLayout.val() : 'grid';
		if (layout && layout !== 'grid') {
			atts.push('layout="' + layout + '"');
		}

		var indicator = $genIndicator.length ? $genIndicator.val() : 'dots';
		if (indicator && indicator !== 'dots' && layout === 'carousel') {
			atts.push('indicator="' + indicator + '"');
		}

		var dotsColor = $genDotsColor.length ? $genDotsColor.val() : '';
		if (dotsColor && dotsColor.toLowerCase() !== '#ff0000' && layout === 'carousel') {
			atts.push('dots_color="' + dotsColor + '"');
		}

		var filter = $genFilter.length ? $genFilter.val() : 'yes';
		if (filter && filter !== 'yes') {
			atts.push('filter="' + filter + '"');
		}

		var defaultFilter = $genDefaultFilter.length ? $genDefaultFilter.val() : 'latest';
		if (defaultFilter && defaultFilter !== 'latest') {
			atts.push('default_filter="' + defaultFilter + '"');
		}

		var limit = $genLimit.length ? $genLimit.val() : '10';
		if (limit && limit !== '10') {
			atts.push('limit="' + limit + '"');
		}

		var gap = $genGap.length ? $genGap.val() : '16';
		if (gap && gap !== '16') {
			atts.push('gap="' + gap + '"');
		}

		var theme = $genTheme.length ? $genTheme.val() : 'light';
		if (theme && theme !== 'light') {
			atts.push('theme="' + theme + '"');
		}

		var infinite = $genInfinite.length ? $genInfinite.val() : 'yes';
		if (infinite && infinite !== 'yes') {
			atts.push('infinite_scroll="' + infinite + '"');
		}

		var cat = $genCategory.length ? $genCategory.val() : '';
		if (cat) {
			atts.push('category="' + cat + '"');
		}

		var shortcode = '[shortsbox_shorts';
		if (atts.length > 0) {
			shortcode += ' ' + atts.join(' ');
		}
		shortcode += ']';

		$generatedCode.text(shortcode);
		toggleCarouselStep();
		updateSummaryBadges();
	}

	$('.yt-gen-control').on('input change', updateGeneratedShortcode);
	updateGeneratedShortcode();

	/* --- Copy Shortcode Button with Toast Alert --- */
	var copyTimeout;
	$copyBtn.on('click', function () {
		var codeText = $generatedCode.text();
		if (!codeText) return;

		navigator.clipboard.writeText(codeText).then(function () {
			$copyToast.stop(true, true).fadeIn(200);
			var origHtml = $copyBtn.html();
			$copyBtn.html('<span class="dashicons dashicons-yes"></span> <span class="yt-btn-text">Copied!</span>');

			clearTimeout(copyTimeout);
			copyTimeout = setTimeout(function () {
				$copyBtn.html(origHtml);
				$copyToast.fadeOut(300);
			}, 3000);
		}).catch(function () {
			// Fallback
			var tempInput = $('<input>');
			$('body').append(tempInput);
			tempInput.val(codeText).select();
			document.execCommand('copy');
			tempInput.remove();

			$copyToast.stop(true, true).fadeIn(200);
			setTimeout(function () {
				$copyToast.fadeOut(300);
			}, 3000);
		});
	});

	/* --- Recipe Cards 1-Click Copy --- */
	$('.yt-recipe-copy-btn').on('click', function () {
		var $btn = $(this);
		var code = $btn.data('code');
		if (!code) return;

		navigator.clipboard.writeText(code).then(function () {
			var orig = $btn.html();
			$btn.html('<span class="dashicons dashicons-yes"></span> Copied!');
			setTimeout(function () {
				$btn.html(orig);
			}, 2000);
		});
	});

	/* ----------------------------------------------------
	 * 4. 1-Click Demo Data Importer
	 * ---------------------------------------------------- */
	var $statusBox = $('#yt_import_status_box');
	var $statusText = $('#yt_import_status_text');

	$(document).on('click', '#yt_import_demo_btn, .yt-import-demo-trigger', function (e) {
		e.preventDefault();
		if (!confirm('This will import 6 sample YouTube Shorts into your WordPress site. Continue?')) {
			return;
		}

		var $triggerBtn = $(this);
		var origText = $triggerBtn.html();
		$triggerBtn.prop('disabled', true).html('<span class="spinner is-active" style="float:none; margin:0 5px 0 0;"></span> Importing...');

		if ($statusBox.length) {
			$statusBox.hide();
		}

		$.ajax({
			url: window.ytShortsAdmin ? ytShortsAdmin.ajaxUrl : ajaxurl,
			type: 'POST',
			data: {
				action: 'shortsbox_import_demo',
				nonce: window.ytShortsAdmin ? ytShortsAdmin.nonce : ''
			},
			success: function (res) {
				$triggerBtn.prop('disabled', false).html(origText);
				if (res.success) {
					if ($statusBox.length) {
						$statusBox.removeClass('notice-error').addClass('notice-success').show();
						$statusText.html(res.data.message + ' <a href="edit.php?post_type=shortsbox_short">View All Shorts &rarr;</a>');
					} else {
						alert(res.data.message);
					}
				} else {
					var msg = res.data && res.data.message ? res.data.message : 'Error importing demo.';
					if ($statusBox.length) {
						$statusBox.removeClass('notice-success').addClass('notice-error').show();
						$statusText.text(msg);
					} else {
						alert(msg);
					}
				}
			},
			error: function () {
				$triggerBtn.prop('disabled', false).html(origText);
				alert('Server communication error during import.');
			}
		});
	});

});
