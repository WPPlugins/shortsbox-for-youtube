/**
 * YouTube Shorts Showcase - Front-End Interactions & Infinite Scroll
 */

(function () {
	'use strict';

	/**
	 * Show Toast notification.
	 */
	function showToast(container, message) {
		var toast = container.querySelector('.yt-toast-notification');
		if (!toast) return;

		toast.textContent = message;
		toast.classList.add('active');

		if (toast._timer) {
			clearTimeout(toast._timer);
		}

		toast._timer = setTimeout(function () {
			toast.classList.remove('active');
		}, 2600);
	}

	/**
	 * Copy text to clipboard with fallback.
	 */
	function copyText(text, onSuccess, onError) {
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(text).then(onSuccess).catch(onError);
		} else {
			var textarea = document.createElement('textarea');
			textarea.value = text;
			textarea.style.position = 'fixed';
			textarea.style.left = '-9999px';
			textarea.style.top = '-9999px';
			document.body.appendChild(textarea);
			textarea.focus();
			textarea.select();
			try {
				document.execCommand('copy');
				onSuccess();
			} catch (e) {
				if (onError) onError();
			}
			document.body.removeChild(textarea);
		}
	}

	/**
	 * Initialize a single YouTube Shorts instance container.
	 */
	function initShortsContainer(container) {
		var grid = container.querySelector('.yt-shorts-grid');
		if (!grid) return;

		var filterButtons = container.querySelectorAll('.yt-filter-btn');
		var modal = container.querySelector('.yt-shorts-modal');
		var iframeHolder = modal ? modal.querySelector('.yt-modal-iframe-holder') : null;
		var modalTitle = modal ? modal.querySelector('.yt-modal-title') : null;
		var modalOpenLink = modal ? modal.querySelector('.yt-modal-open-link') : null;
		var modalCopyBtn = modal ? modal.querySelector('.yt-modal-copy-btn') : null;
		var modalClose = modal ? modal.querySelector('.yt-modal-close') : null;
		var modalBackdrop = modal ? modal.querySelector('.yt-modal-backdrop') : null;
		var modalPrev = modal ? modal.querySelector('.yt-modal-prev') : null;
		var modalNext = modal ? modal.querySelector('.yt-modal-next') : null;

		var sentinel = container.querySelector('.yt-infinite-sentinel');
		var spinner = container.querySelector('.yt-infinite-spinner');
		var endNotice = container.querySelector('.yt-infinite-end');

		var isInfinite = container.dataset.infinite !== 'no';
		var currentPage = parseInt(container.dataset.page || '1', 10);
		var isLoading = false;
		var hasMore = true;
		var currentFilter = container.dataset.filter || 'latest';

		var currentActiveIndex = 0;
		var isAutoplay = container.dataset.autoplay !== 'no';

		/* ----------------------------------------------------
		 * 1. Filtering (Latest, Popular, Oldest)
		 * ---------------------------------------------------- */
		filterButtons.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var filterType = btn.getAttribute('data-filter');
				if (btn.classList.contains('active')) return;

				filterButtons.forEach(function (b) { b.classList.remove('active'); });
				btn.classList.add('active');
				currentFilter = filterType;
				container.dataset.filter = filterType;

				// Sort existing items in grid
				var realCards = getRealCards();
				grid.classList.add('yt-animating');

				setTimeout(function () {
					// Remove clones before sorting
					var oldClones = grid.querySelectorAll('.yt-card-clone');
					oldClones.forEach(function (c) { c.remove(); });

					realCards.sort(function (a, b) {
						var dateA = parseInt(a.dataset.date, 10) || 0;
						var dateB = parseInt(b.dataset.date, 10) || 0;
						var viewsA = parseInt(a.dataset.views, 10) || 0;
						var viewsB = parseInt(b.dataset.views, 10) || 0;

						if (filterType === 'popular') {
							return viewsB - viewsA;
						} else if (filterType === 'oldest') {
							return dateA - dateB;
						} else {
							// latest
							return dateB - dateA;
						}
					});

					// Re-append in sorted order and update data-index
					realCards.forEach(function (card, idx) {
						card.dataset.index = idx;
						grid.appendChild(card);
					});

					grid.classList.remove('yt-animating');

					if (isCarousel) {
						setupCarouselInfiniteLoop(false);
						updateDots();
						syncProgressBar();
					}
				}, 120);
			});
		});

		/* ----------------------------------------------------
		 * 2. Kebab Menu (3 dots) & Dropdowns
		 * ---------------------------------------------------- */
		container.addEventListener('click', function (e) {
			var kebabBtn = e.target.closest('.yt-kebab-btn');
			var copyBtn = e.target.closest('.yt-copy-link-btn');
			var shareBtn = e.target.closest('.yt-share-btn');

			// Kebab button toggle
			if (kebabBtn) {
				e.stopPropagation();
				var dropdown = kebabBtn.nextElementSibling;
				var wasOpen = dropdown.classList.contains('open');

				closeAllDropdowns();

				if (!wasOpen) {
					dropdown.classList.add('open');
				}
				return;
			}

			// Copy link clicked
			if (copyBtn) {
				e.preventDefault();
				e.stopPropagation();
				var url = copyBtn.getAttribute('data-url');
				copyText(url, function () {
					showToast(container, (window.shortsboxData && shortsboxData.i18n.copied) || 'Link copied to clipboard!');
				}, function () {
					showToast(container, (window.shortsboxData && shortsboxData.i18n.copyError) || 'Failed to copy link.');
				});
				closeAllDropdowns();
				return;
			}

			// Share button clicked
			if (shareBtn) {
				e.preventDefault();
				e.stopPropagation();
				var shareUrl = shareBtn.getAttribute('data-url');
				var shareTitle = shareBtn.getAttribute('data-title');

				if (navigator.share) {
					navigator.share({
						title: shareTitle,
						url: shareUrl
					}).catch(function () {});
				} else {
					copyText(shareUrl, function () {
						showToast(container, (window.shortsboxData && shortsboxData.i18n.copied) || 'Link copied to clipboard!');
					}, function () {});
				}
				closeAllDropdowns();
				return;
			}

			// Clicking anywhere else closes dropdowns
			closeAllDropdowns();
		});

		function closeAllDropdowns() {
			var openDropdowns = container.querySelectorAll('.yt-kebab-dropdown.open');
			openDropdowns.forEach(function (d) {
				d.classList.remove('open');
			});
		}

		/* ----------------------------------------------------
		 * 3. Infinite Scroll (AJAX Load More)
		 * ---------------------------------------------------- */
		function loadMoreShorts(callback) {
			if (isLoading || !hasMore || !window.shortsboxData) return;

			isLoading = true;
			if (spinner) spinner.style.display = 'inline-block';

			var formData = new FormData();
			formData.append('action', 'shortsbox_load_more');
			formData.append('nonce', shortsboxData.nonce);
			formData.append('page', currentPage + 1);
			formData.append('limit', container.dataset.limit || '10');
			formData.append('channel', container.dataset.channel || '');
			formData.append('ids', container.dataset.ids || '');
			formData.append('category', container.dataset.category || '');
			formData.append('filter', currentFilter);
			formData.append('show_title', container.dataset.showTitle || 'yes');
			formData.append('show_menu', container.dataset.showMenu || 'yes');
			formData.append('title_action', container.dataset.titleAction || 'modal');
			formData.append('channel_url', container.dataset.channelUrl || '');

			fetch(shortsboxData.ajaxUrl, {
				method: 'POST',
				body: formData
			})
			.then(function (res) { return res.json(); })
			.then(function (res) {
				if (spinner) spinner.style.display = 'none';
				isLoading = false;

				if (res.success && res.data) {
					var html = res.data.html;
					if (html && html.trim()) {
						var temp = document.createElement('div');
						temp.innerHTML = html;
						var newCards = Array.from(temp.querySelectorAll('.yt-short-card'));

						if (isCarousel) {
							var firstSuffix = grid.querySelector('.yt-card-clone-suffix');
							newCards.forEach(function (card) {
								card.classList.add('yt-card-new');
								if (firstSuffix) {
									grid.insertBefore(card, firstSuffix);
								} else {
									grid.appendChild(card);
								}
							});
							setupCarouselInfiniteLoop(true);
						} else {
							newCards.forEach(function (card) {
								card.classList.add('yt-card-new');
								grid.appendChild(card);
							});
						}

						// Re-index all real cards
						var allCards = getRealCards();
						allCards.forEach(function (c, idx) {
							c.dataset.index = idx;
						});

						currentPage++;
						container.dataset.page = currentPage;
					}

					if (!res.data.has_more || (res.data.count === 0)) {
						hasMore = false;
						if (endNotice && !isCarousel) endNotice.style.display = 'block';
						if (sentinel && observer) observer.unobserve(sentinel);
					}

					if (callback) callback();
				} else {
					hasMore = false;
					if (endNotice) endNotice.style.display = 'block';
				}
			})
			.catch(function () {
				if (spinner) spinner.style.display = 'none';
				isLoading = false;
			});
		}

		// Initialize IntersectionObserver for Sentinel
		var observer = null;
		if (isInfinite && sentinel && window.IntersectionObserver) {
			observer = new IntersectionObserver(function (entries) {
				if (entries[0].isIntersecting && !isLoading && hasMore) {
					loadMoreShorts();
				}
			}, {
				rootMargin: '280px 0px 280px 0px'
			});

			observer.observe(sentinel);
		}

		/* ----------------------------------------------------
		 * 4. Lightbox / Modal Video Player (Infinite Loop & Continuous Flow)
		 * ---------------------------------------------------- */
		function getRealCards() {
			return Array.from(grid.querySelectorAll('.yt-short-card:not(.yt-card-clone)'));
		}

		/* ----------------------------------------------------
		 * 4. Lightbox / Modal Video Player (Infinite Loop & Continuous Flow)
		 * ---------------------------------------------------- */
		function getSortedCards() {
			return getRealCards();
		}

		function openModalAt(index) {
			var cards = getSortedCards();
			if (!cards.length) return;

			// Infinite navigation logic:
			// If moving forward beyond available cards and hasMore, load more on-the-fly!
			if (index >= cards.length) {
				if (hasMore && isInfinite) {
					loadMoreShorts(function () {
						openModalAt(index);
					});
					return;
				} else {
					// Loop seamlessly back to start
					index = 0;
				}
			}

			// If moving backward past first card, wrap to end
			if (index < 0) {
				index = cards.length - 1;
			}

			currentActiveIndex = index;
			var targetCard = cards[currentActiveIndex];
			var videoId = targetCard.dataset.id;
			var title = targetCard.dataset.title;
			var url = targetCard.dataset.url;

			if (!videoId) return;

			// Update title and links
			if (modalTitle) modalTitle.textContent = title;
			if (modalOpenLink) modalOpenLink.href = url;
			if (modalCopyBtn) modalCopyBtn.setAttribute('data-url', url);

			// Inject embedded YouTube Player iframe with loop & autoplay
			var embedUrl = 'https://www.youtube.com/embed/' + encodeURIComponent(videoId) +
				'?autoplay=' + (isAutoplay ? '1' : '0') +
				'&enablejsapi=1&rel=0&modestbranding=1&loop=1&playlist=' + encodeURIComponent(videoId);

			if (iframeHolder) {
				iframeHolder.innerHTML = '<iframe src="' + embedUrl + '" title="' + (title || 'YouTube Short') + '" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
			}

			if (modal) {
				modal.classList.add('active');
				modal.setAttribute('aria-hidden', 'false');
				document.body.style.overflow = 'hidden';
			}
		}

		function closeModal() {
			if (modal) {
				modal.classList.remove('active');
				modal.setAttribute('aria-hidden', 'true');
			}
			if (iframeHolder) {
				iframeHolder.innerHTML = '';
			}
			document.body.style.overflow = '';
		}

		// Click on card poster to open
		grid.addEventListener('click', function (e) {
			// If clicking on direct channel or video link, let browser navigate natively
			if (e.target.closest('.yt-card-title-link')) {
				return;
			}

			var poster = e.target.closest('.yt-card-poster');
			var titleElem = e.target.closest('.yt-card-title');
			var card = e.target.closest('.yt-short-card');

			if ((poster || titleElem) && card) {
				if (hasDragged) return;

				var videoId = card.dataset.id;
				var cards = getSortedCards();
				var idx = cards.findIndex(function (c) {
					return c.dataset.id === videoId;
				});
				if (idx !== -1) {
					openModalAt(idx);
				}
			}
		});

		// Modal Controls
		if (modalClose) {
			modalClose.addEventListener('click', closeModal);
		}
		if (modalBackdrop) {
			modalBackdrop.addEventListener('click', closeModal);
		}
		if (modalPrev) {
			modalPrev.addEventListener('click', function () {
				openModalAt(currentActiveIndex - 1);
			});
		}
		if (modalNext) {
			modalNext.addEventListener('click', function () {
				openModalAt(currentActiveIndex + 1);
			});
		}

		// Modal copy button
		if (modalCopyBtn) {
			modalCopyBtn.addEventListener('click', function () {
				var url = modalCopyBtn.getAttribute('data-url');
				if (url) {
					copyText(url, function () {
						showToast(container, (window.shortsboxData && shortsboxData.i18n.copied) || 'Link copied to clipboard!');
					}, function () {});
				}
			});
		}

		// Keyboard controls when modal is active
		document.addEventListener('keydown', function (e) {
			if (!modal || !modal.classList.contains('active')) return;

			if (e.key === 'Escape') {
				closeModal();
			} else if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
				openModalAt(currentActiveIndex + 1);
			} else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
				openModalAt(currentActiveIndex - 1);
			}
		});

		/* ----------------------------------------------------
		 * 5. Carousel Navigation, True Infinite Loop & Indicators
		 * ---------------------------------------------------- */
		var prevCarouselBtn = container.querySelector('.yt-carousel-prev');
		var nextCarouselBtn = container.querySelector('.yt-carousel-next');
		var dotsContainer = container.querySelector('.yt-carousel-dots');
		var progressBar = container.querySelector('.yt-carousel-progress-bar');
		var isCarousel = container.classList.contains('layout-carousel');
		var isWrapping = false;
		var scrollEndTimer = null;

		/**
		 * Setup clone buffers at front and back for seamless infinite loop.
		 * Eliminates the rewind animation when reaching the last card.
		 */
		function setupCarouselInfiniteLoop(preservePosition) {
			if (!isCarousel) return;

			var realCards = getRealCards();
			if (realCards.length < 2) return;

			// Remove existing clones
			var oldClones = grid.querySelectorAll('.yt-card-clone');
			oldClones.forEach(function (c) { c.remove(); });

			var cloneCount = Math.min(realCards.length, 6);

			// Prefix clones from end of real cards
			var prefixFragment = document.createDocumentFragment();
			for (var i = realCards.length - cloneCount; i < realCards.length; i++) {
				var pClone = realCards[i].cloneNode(true);
				pClone.classList.add('yt-card-clone', 'yt-card-clone-prefix');
				pClone.removeAttribute('id');
				prefixFragment.appendChild(pClone);
			}
			grid.insertBefore(prefixFragment, realCards[0]);

			// Suffix clones from start of real cards
			var suffixFragment = document.createDocumentFragment();
			for (var j = 0; j < cloneCount; j++) {
				var sClone = realCards[j].cloneNode(true);
				sClone.classList.add('yt-card-clone', 'yt-card-clone-suffix');
				sClone.removeAttribute('id');
				suffixFragment.appendChild(sClone);
			}
			grid.appendChild(suffixFragment);

			// Position scroll at the first real card
			if (!preservePosition) {
				requestAnimationFrame(function () {
					var firstReal = getRealCards()[0];
					if (firstReal && firstReal.offsetLeft > 0) {
						grid.style.scrollBehavior = 'auto';
						grid.scrollLeft = firstReal.offsetLeft;
						grid.offsetHeight;
						grid.style.scrollBehavior = '';
					}
				});
			}
		}

		/**
		 * Silently normalize scroll position between clones and real cards.
		 */
		function checkLoopBoundary() {
			if (!isCarousel || isWrapping) return false;

			var realCards = getRealCards();
			var firstSuffixClone = grid.querySelector('.yt-card-clone-suffix');
			if (realCards.length < 2 || !firstSuffixClone) return false;

			var firstRealCard = realCards[0];
			var repeatDistance = firstSuffixClone.offsetLeft - firstRealCard.offsetLeft;
			if (repeatDistance <= 0) return false;

			var didWrap = false;

			// Scrolled forward into suffix clones -> silently shift back to real card
			if (grid.scrollLeft >= firstSuffixClone.offsetLeft - 10) {
				isWrapping = true;
				grid.style.scrollSnapType = 'none';
				grid.style.scrollBehavior = 'auto';
				while (grid.scrollLeft >= firstSuffixClone.offsetLeft - 10) {
					grid.scrollLeft -= repeatDistance;
				}
				grid.offsetHeight;
				grid.style.scrollBehavior = '';
				grid.style.scrollSnapType = '';
				isWrapping = false;
				didWrap = true;
			} else if (grid.scrollLeft < firstRealCard.offsetLeft - 10) {
				// Scrolled backward into prefix clones -> silently shift forward to real card
				isWrapping = true;
				grid.style.scrollSnapType = 'none';
				grid.style.scrollBehavior = 'auto';
				while (grid.scrollLeft < firstRealCard.offsetLeft - 10) {
					grid.scrollLeft += repeatDistance;
				}
				grid.offsetHeight;
				grid.style.scrollBehavior = '';
				grid.style.scrollSnapType = '';
				isWrapping = false;
				didWrap = true;
			}

			return didWrap;
		}

		function syncActiveDot() {
			if (!dotsContainer) return;
			var dots = dotsContainer.querySelectorAll('.yt-carousel-dot');
			if (!dots.length) return;

			var realCards = getRealCards();
			var firstSuffixClone = grid.querySelector('.yt-card-clone-suffix');
			if (!realCards.length) return;

			var firstRealCard = realCards[0];
			var repeatDistance = firstSuffixClone ? (firstSuffixClone.offsetLeft - firstRealCard.offsetLeft) : 0;

			var targetOffset = grid.scrollLeft;
			if (repeatDistance > 0) {
				var relativeScroll = grid.scrollLeft - firstRealCard.offsetLeft;
				var normalizedScroll = ((relativeScroll % repeatDistance) + repeatDistance) % repeatDistance;
				targetOffset = firstRealCard.offsetLeft + normalizedScroll;
			}

			var minDiff = Infinity;
			var closestRealIdx = 0;

			realCards.forEach(function (card, idx) {
				var diff = Math.abs(card.offsetLeft - targetOffset);
				if (diff < minDiff) {
					minDiff = diff;
					closestRealIdx = idx;
				}
			});

			var activeDotIdx = Math.min(dots.length - 1, Math.round((closestRealIdx / (realCards.length - 1)) * (dots.length - 1)));

			dots.forEach(function (d, idx) {
				if (idx === activeDotIdx) {
					d.classList.add('active');
				} else {
					d.classList.remove('active');
				}
			});
		}

		function syncProgressBar() {
			if (!progressBar) return;
			var realCards = getRealCards();
			var firstSuffixClone = grid.querySelector('.yt-card-clone-suffix');
			if (!realCards.length) return;

			var firstRealCard = realCards[0];
			var repeatDistance = firstSuffixClone ? (firstSuffixClone.offsetLeft - firstRealCard.offsetLeft) : (grid.scrollWidth - grid.clientWidth);
			if (repeatDistance <= 0) {
				progressBar.style.width = '100%';
				return;
			}

			var relativeScroll = grid.scrollLeft - firstRealCard.offsetLeft;
			var normalizedScroll = ((relativeScroll % repeatDistance) + repeatDistance) % repeatDistance;
			var pct = Math.min(100, Math.max(12, ((normalizedScroll + grid.clientWidth) / repeatDistance) * 100));
			progressBar.style.width = pct + '%';
		}

		function updateDots() {
			if (!dotsContainer) return;

			var realCards = getRealCards();
			if (!realCards.length) return;

			var pageSize = Math.max(280, grid.clientWidth * 0.85);
			var firstSuffixClone = grid.querySelector('.yt-card-clone-suffix');
			var totalSpan = firstSuffixClone ? (firstSuffixClone.offsetLeft - realCards[0].offsetLeft) : (grid.scrollWidth - grid.clientWidth);

			if (totalSpan <= 10) {
				dotsContainer.innerHTML = '';
				return;
			}

			var dotCount = Math.min(realCards.length, Math.max(2, Math.ceil(totalSpan / pageSize) + 1));

			if (dotsContainer.children.length !== dotCount) {
				dotsContainer.innerHTML = '';
				for (var i = 0; i < dotCount; i++) {
					var dot = document.createElement('button');
					dot.type = 'button';
					dot.className = 'yt-carousel-dot' + (i === 0 ? ' active' : '');
					dot.setAttribute('data-dot-index', i);
					dot.setAttribute('aria-label', 'Go to slide ' + (i + 1));
					dot.addEventListener('click', function () {
						var targetDotIndex = parseInt(this.getAttribute('data-dot-index'), 10);
						var targetCardIdx = Math.round((targetDotIndex / (dotCount - 1)) * (realCards.length - 1));
						var targetCard = realCards[targetCardIdx];
						if (targetCard) {
							grid.scrollTo({ left: targetCard.offsetLeft, behavior: 'smooth' });
						}
					});
					dotsContainer.appendChild(dot);
				}
			}

			syncActiveDot();
		}

		if (isCarousel) {
			// Initialize continuous infinite loop clone buffer
			setupCarouselInfiniteLoop(false);
			updateDots();
			syncProgressBar();

			window.addEventListener('resize', function () {
				updateDots();
				syncProgressBar();
			});

			// Arrow Navigation: Continuous forward & backward looping without rewinds
			if (prevCarouselBtn) {
				prevCarouselBtn.addEventListener('click', function () {
					checkLoopBoundary();
					var step = Math.max(240, grid.clientWidth * 0.75);
					grid.scrollBy({ left: -step, behavior: 'smooth' });
				});
			}

			if (nextCarouselBtn) {
				nextCarouselBtn.addEventListener('click', function () {
					checkLoopBoundary();

					// If has more items to fetch via AJAX in background, fetch before reaching end
					if (isInfinite && hasMore && !isLoading) {
						var maxScroll = grid.scrollWidth - grid.clientWidth - 450;
						if (grid.scrollLeft >= maxScroll) {
							loadMoreShorts(function () {
								setupCarouselInfiniteLoop(true);
								updateDots();
							});
						}
					}

					var step = Math.max(240, grid.clientWidth * 0.75);
					grid.scrollBy({ left: step, behavior: 'smooth' });
				});
			}

			// Scroll Listener for Real-time Dots, Progress & Seamless Boundary Normalization
			grid.addEventListener('scroll', function () {
				syncActiveDot();
				syncProgressBar();

				// Debounce silent loop wrap when smooth scroll settles
				clearTimeout(scrollEndTimer);
				scrollEndTimer = setTimeout(function () {
					checkLoopBoundary();
				}, 140);

				// Infinite AJAX load when reaching end of available batch
				if (isInfinite && hasMore && !isLoading) {
					if (grid.scrollLeft + grid.clientWidth >= grid.scrollWidth - 450) {
						loadMoreShorts(function () {
							setupCarouselInfiniteLoop(true);
							updateDots();
						});
					}
				}
			});

			// Native scrollend event for instant boundary reset
			if ('onscrollend' in window) {
				grid.addEventListener('scrollend', function () {
					checkLoopBoundary();
					syncActiveDot();
					syncProgressBar();
				});
			}

			// Mobile touch swipe normalization
			grid.addEventListener('touchend', function () {
				setTimeout(checkLoopBoundary, 150);
			});

			// Desktop Grab-to-Scroll (Mouse Drag)
			var isMouseDown = false;
			var startX = 0;
			var startScrollLeft = 0;
			var hasDragged = false;

			grid.addEventListener('mousedown', function (e) {
				if (e.target.closest('.yt-kebab-btn') || e.target.closest('.yt-kebab-dropdown')) return;
				isMouseDown = true;
				hasDragged = false;
				grid.classList.add('is-dragging');
				startX = e.pageX - grid.offsetLeft;
				startScrollLeft = grid.scrollLeft;
			});

			window.addEventListener('mouseup', function () {
				if (isMouseDown) {
					isMouseDown = false;
					grid.classList.remove('is-dragging');
					checkLoopBoundary();
					setTimeout(function () {
						hasDragged = false;
					}, 50);
				}
			});

			grid.addEventListener('mousemove', function (e) {
				if (!isMouseDown) return;
				e.preventDefault();
				var x = e.pageX - grid.offsetLeft;
				var walk = (x - startX) * 1.4;
				if (Math.abs(walk) > 5) {
					hasDragged = true;
				}
				grid.scrollLeft = startScrollLeft - walk;
			});

			// Prevent accidental card click while dragging
			grid.addEventListener('click', function (e) {
				if (hasDragged) {
					e.stopPropagation();
					e.preventDefault();
				}
			}, true);
		}
	}

	/**
	 * Init all instances on DOM ready.
	 */
	function init() {
		var containers = document.querySelectorAll('.yt-shorts-container');
		containers.forEach(function (container) {
			initShortsContainer(container);
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}

})();
