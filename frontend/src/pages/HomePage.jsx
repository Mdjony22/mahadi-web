import React, { useState, useEffect, useMemo, useCallback } from 'react';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';
import { api } from '../services/api';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { GAME_IMAGE_PLACEHOLDER, resolveGameImageUrl } from '../utils/gameImage';

/* ========================================================
   MEMOIZED SUB-COMPONENTS (Isolate re-renders & lag)
======================================================== */

// 1. Hero Image Slider Carousel (Isolated 5s interval)
const HeroSlider = React.memo(function HeroSlider({ sliders, t }) {
  const [heroSlideIdx, setHeroSlideIdx] = useState(0);

  useEffect(() => {
    if (sliders.length <= 1) return;
    const interval = setInterval(() => {
      setHeroSlideIdx((prev) => (prev + 1) % sliders.length);
    }, 5000);
    return () => clearInterval(interval);
  }, [sliders.length]);

  return (
    <div className="hero-section">
      <div className="slider-container" id="hero-slider-box">
        {sliders.length > 0 ? (
          sliders.map((slide, idx) => (
            <div key={slide.id || idx} className={`slide ${idx === heroSlideIdx ? 'active' : ''}`}>
              <a href={slide.link_url || '#'} className="hero-image-slide">
                <img
                  src={slide.image_url}
                  alt={t(slide.title_bn, slide.title_en) || 'Slider'}
                  className="hero-slide-img"
                  width="1200"
                  height="396"
                  fetchPriority={idx === 0 ? 'high' : 'auto'}
                  loading={idx === 0 ? 'eager' : 'lazy'}
                  decoding="async"
                />
                {(slide.title_bn || slide.title_en) && (
                  <div className="hero-slide-overlay">
                    <div className="hero-slide-title">{t(slide.title_bn, slide.title_en)}</div>
                    {slide.subtitle_bn && (
                      <div className="hero-slide-subtitle">{t(slide.subtitle_bn, slide.subtitle_en)}</div>
                    )}
                  </div>
                )}
              </a>
            </div>
          ))
        ) : (
          <div className="slide active">
            <div className="banner-content banner-1">
              <div className="banner-brand">{initData?.settings?.site_name || 'Platform'}</div>
              <div className="banner-title">{t('১০০% স্বাগতম বোনাস', '100% Welcome Bonus')}</div>
              <div className="banner-sub">{t('২৪/৭ লাইভ ক্যাসিনো ও দ্রুত ক্যাশআউট', '24/7 Live Casino & Instant Cashout')}</div>
            </div>
          </div>
        )}
      </div>

      {sliders.length > 1 && (
        <div className="slider-dots" id="hero-dots-container">
          {sliders.map((_, idx) => (
            <div
              key={idx}
              className={`dot ${idx === heroSlideIdx ? 'active' : ''}`}
              onClick={() => setHeroSlideIdx(idx)}
            ></div>
          ))}
        </div>
      )}
    </div>
  );
});

// 2. Individual Game Card (Memoized - zero re-renders unless favorite changes)
const GameCard = React.memo(function GameCard({ game, isFav, onLaunch, onToggleFav, showHotBadge = false, priority = false }) {
  const [hasError, setHasError] = useState(false);
  const gId = game.id || game.game_id || game.game_uid;
  const thumb = resolveGameImageUrl(game.thumbnail || game.logo);

  const handleClick = useCallback(() => {
    onLaunch(gId, game.name, {
      from_api: !game.id && Boolean(game.game_id || game.game_uid),
      game_uid: game.game_uid || game.game_id || gId,
      brand_id: game.brand_id || null,
      thumbnail: thumb,
    });
  }, [onLaunch, gId, game.id, game.game_id, game.game_uid, game.brand_id, game.name, thumb]);

  const imgSrc = hasError ? GAME_IMAGE_PLACEHOLDER : thumb;

  return (
    <div
      className="game-card game-item-card"
      onClick={handleClick}
      role="button"
      tabIndex={0}
    >
      <div className="game-thumbnail-wrapper">
        <img
          src={imgSrc}
          alt={game.name}
          loading={priority ? 'eager' : 'lazy'}
          decoding="async"
          referrerPolicy="no-referrer"
          onError={() => setHasError(true)}
          width="120"
          height="120"
        />
        {showHotBadge && Boolean(game.is_hot) && (
          <span className="game-badge-hot">
            <i className="fa-solid fa-fire" style={{ fontSize: '7px' }}></i> HOT
          </span>
        )}
        <div className="game-hover-overlay">
          <button className="btn-play-action" type="button">
            <i className="fa-solid fa-play" style={{ fontSize: '9px' }}></i> PLAY
          </button>
        </div>
      </div>

      <button
        className={`game-fav-btn ${isFav ? 'active' : ''}`}
        onClick={(e) => {
          e.stopPropagation();
          onToggleFav(e, gId);
        }}
        title={isFav ? 'Remove from favorites' : 'Add to favorites'}
        type="button"
      >
        <i className="fa-solid fa-heart" style={{ color: isFav ? '#ef4444' : 'rgba(255,255,255,0.6)' }}></i>
      </button>
    </div>
  );
});

// 3. Continuous Infinite Providers Marquee (Memoized)
const ProvidersMarquee = React.memo(function ProvidersMarquee({ providers, onSelectProvider, t }) {
  const marqueeProviders = useMemo(() => {
    return (providers || []).slice(0, 24);
  }, [providers]);

  if (!providers || providers.length === 0) return null;

  return (
    <div className="game-section-shelf" id="providersShelf" style={{ background: 'var(--bg-main, #070b18)' }}>
      <div className="shelf-header">
        <div className="shelf-title">
          <i className="fa-solid fa-cubes" style={{ color: '#c084fc' }}></i>
          <span>{t('গেম প্রোভাইডার্স', 'Game Providers')}</span>
        </div>
        <Link to="/all-games" className="shelf-action-btn">
          <span>{t('সকল প্রোভাইডার', 'All Providers')}</span>
          <i className="fa-solid fa-chevron-right" style={{ fontSize: '9px' }}></i>
        </Link>
      </div>

      <div className="providers-marquee-wrapper">
        <div className="providers-marquee-track">
          {marqueeProviders.concat(marqueeProviders).map((prov, idx) => (
            <div
              key={`marquee-${prov.brand_id || prov.id}-${idx}`}
              className="provider-logo-pill"
              onClick={() => onSelectProvider(prov.brand_id)}
              title={prov.name}
              style={{ cursor: 'pointer' }}
            >
              {prov.logo ? (
                <img
                  src={resolveGameImageUrl(prov.logo)}
                  alt={prov.name}
                  className="provider-logo-img"
                  loading="lazy"
                  decoding="async"
                  onError={(e) => {
                    e.target.style.display = 'none';
                    if (e.target.nextSibling) e.target.nextSibling.style.display = 'inline';
                  }}
                />
              ) : null}
              <span className="provider-logo-name" style={{ display: prov.logo ? 'none' : 'inline' }}>
                {prov.name}
              </span>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
});

// 4. Footer Slider (Isolated 4s interval)
const FooterSlider = React.memo(function FooterSlider({ footerSliders, t }) {
  const [footerSlideIdx, setFooterSlideIdx] = useState(0);

  useEffect(() => {
    if (footerSliders.length <= 1) return;
    const interval = setInterval(() => {
      setFooterSlideIdx((prev) => (prev + 1) % footerSliders.length);
    }, 4000);
    return () => clearInterval(interval);
  }, [footerSliders.length]);

  return (
    <div className="footer-slider-container" id="footer-slider-box">
      {footerSliders.length > 0 ? (
        footerSliders.map((fSlide, idx) => (
          <a
            key={fSlide.id || idx}
            href={fSlide.target_url || '#'}
            className={`footer-slide ${idx === footerSlideIdx ? 'active' : ''}`}
            title={fSlide.title}
          >
            <img src={fSlide.image_url} alt={fSlide.title || 'Slide'} loading="lazy" decoding="async" />
          </a>
        ))
      ) : (
        <Link to="/register" className="footer-slide active">
          <div
            style={{
              width: '100%',
              height: '100%',
              background: 'linear-gradient(135deg, #1e1b4b 0%, #0f172a 100%)',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              color: '#ffd700',
              fontWeight: 'bold',
              fontSize: '18px',
              letterSpacing: '1px',
            }}
          >
            REFER & EARN BONUS
          </div>
        </Link>
      )}

      {footerSliders.length > 1 && (
        <div className="footer-slider-dots">
          {footerSliders.map((_, idx) => (
            <div
              key={idx}
              className={`footer-dot ${idx === footerSlideIdx ? 'active' : ''}`}
              onClick={() => setFooterSlideIdx(idx)}
            ></div>
          ))}
        </div>
      )}
    </div>
  );
});

/* ========================================================
   MAIN HOME PAGE COMPONENT
======================================================== */
export default function HomePage() {
  const { initData, user, openLoginModal, openGame, showToast, closeDialog } = useAuth();
  const { t } = useLang();
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();
  const urlCategory = searchParams.get('category') || searchParams.get('cat');

  // State
  const [activeCategoryKey, setActiveCategoryKey] = useState(() => {
    const params = new URLSearchParams(window.location.search);
    return params.get('category') || params.get('cat') || 'hot';
  });
  const [searchQuery, setSearchQuery] = useState('');
  const [debouncedQuery, setDebouncedQuery] = useState('');
  const [searchApiGames, setSearchApiGames] = useState([]);
  const [isSearchingApi, setIsSearchingApi] = useState(false);
  const [favorites, setFavorites] = useState([]);
  const [homeVisibleGamesCount, setHomeVisibleGamesCount] = useState(36);

  const sliders = initData?.sliders || [];
  const announcements = initData?.announcements || [];
  const categories = initData?.categories || [];
  const providers = initData?.providers || [];
  const popularGames = initData?.popular_games || [];
  const footerSliders = initData?.footer_sliders || [];

  // Smooth scroll to category shelf & pill
  const scrollToCategorySection = useCallback((catKey) => {
    setTimeout(() => {
      const navEl = document.getElementById('category-nav-section') || document.getElementById('categoryContentShelf');
      if (navEl) {
        navEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
      if (catKey) {
        const pill = document.querySelector(`.category-pill[data-key="${catKey}"]`);
        if (pill) {
          pill.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
        }
      }
    }, 120);
  }, []);

  // Listen to external sidebar category selection events
  useEffect(() => {
    const handleCategorySelectEvent = (e) => {
      const catKey = e.detail;
      if (catKey) {
        setActiveCategoryKey(catKey);
        setSearchQuery('');
        scrollToCategorySection(catKey);
      }
    };
    window.addEventListener('app_select_category', handleCategorySelectEvent);
    return () => window.removeEventListener('app_select_category', handleCategorySelectEvent);
  }, [scrollToCategorySection]);

  // Sync category if URL parameter ?category=... changes
  useEffect(() => {
    if (urlCategory) {
      setActiveCategoryKey(urlCategory);
      setSearchQuery('');
      scrollToCategorySection(urlCategory);
    }
  }, [urlCategory, scrollToCategorySection]);

  // Initialize favorite IDs from initData
  useEffect(() => {
    if (initData?.favorite_ids) {
      setFavorites(initData.favorite_ids);
    }
  }, [initData]);

  // Set default category to first category if available and no category selected
  useEffect(() => {
    if (categories.length > 0 && !activeCategoryKey) {
      setActiveCategoryKey(categories[0].key);
    }
  }, [categories, activeCategoryKey]);

  // Reset visible count on category or search change
  useEffect(() => {
    setHomeVisibleGamesCount(36);
  }, [activeCategoryKey, debouncedQuery]);

  // Debounce search input for high performance & zero lag
  useEffect(() => {
    const handler = setTimeout(() => {
      setDebouncedQuery(searchQuery.trim());
    }, 250);
    return () => clearTimeout(handler);
  }, [searchQuery]);

  // Live API search integration
  useEffect(() => {
    if (!debouncedQuery) {
      setSearchApiGames([]);
      setIsSearchingApi(false);
      return;
    }

    let isCancelled = false;
    setIsSearchingApi(true);

    api.fetchApiGames({ limit: 0 })
      .then((res) => {
        if (!isCancelled) {
          const games = res?.games || [];
          const q = debouncedQuery.toLowerCase();
          const matched = games.filter((g) => (g.name || '').toLowerCase().includes(q));
          setSearchApiGames(matched);
          setIsSearchingApi(false);
        }
      })
      .catch(() => {
        if (!isCancelled) {
          setIsSearchingApi(false);
        }
      });

    return () => {
      isCancelled = true;
    };
  }, [debouncedQuery]);

  // Handle Game Launch (Memoized callback)
  const handleLaunchGame = useCallback(async (gameId, gameName, gameMeta = {}) => {
    if (!user) {
      showToast('error', t('গেমটি খেলতে আপনার অ্যাকাউন্টে লগইন করুন।', 'Please login to your account to play this game.'), t('সংযোগ ব্যর্থ হয়েছে', 'Connection Failed'), { action: 'login' });
      return;
    }

    try {
      showToast('game_launch', gameName || t('গেম চালু হচ্ছে...', 'Launching game...'), gameName, { isGameLaunch: true, gameName, duration: 15000 });
      const res = await api.launchGame(gameId, {
        game_name: gameName,
        brand_id: gameMeta.brand_id ?? null,
        game_uid: gameMeta.game_uid ?? gameId,
        thumbnail: gameMeta.thumbnail || null,
        from_api: Boolean(gameMeta.from_api),
      });
      if (res && res.success && res.launchUrl) {
        closeDialog();
        openGame(res.launchUrl, gameName || res.game?.name || 'Game', false);
      } else {
        const msg = res?.message || t('গেমটি চালু করা যায়নি। অনুগ্রহ করে ডিপোজিট করুন বা পুনরায় চেষ্টা করুন।', 'Unable to launch game. Please check balance or try again.');
        showToast('error', msg);
      }
    } catch (err) {
      const msg = err.data?.message || err.message || t('গেম সংযোগ ব্যর্থ হয়েছে', 'Failed to connect to game');
      showToast('error', msg);
    }
  }, [user, openLoginModal, openGame, showToast, closeDialog, t]);

  // Handle Favorite Toggle (Memoized callback)
  const handleToggleFavorite = useCallback(async (e, gameId) => {
    e.stopPropagation();
    if (!user) {
      openLoginModal();
      return;
    }

    try {
      const res = await api.toggleFavorite(gameId);
      if (res && res.success) {
        if (res.is_favorite) {
          setFavorites((prev) => [...prev, gameId]);
          showToast('success', t('প্রিয় তালিকায় যুক্ত করা হয়েছে', 'Added to favorites'));
        } else {
          setFavorites((prev) => prev.filter((id) => id !== gameId));
          showToast('info', t('প্রিয় তালিকা থেকে সরানো হয়েছে', 'Removed from favorites'));
        }
      }
    } catch (err) {
      console.error('Error toggling favorite:', err);
    }
  }, [user, openLoginModal, showToast, t]);

  // Fast O(1) Favorite Lookup Set
  const favoritesSet = useMemo(() => {
    return new Set(favorites.map(String));
  }, [favorites]);

  // Flatten all local games ONLY when user is actively searching
  const allLocalGames = useMemo(() => {
    if (!debouncedQuery) return [];
    const map = new Map();
    (initData?.featured_games || []).forEach((g) => {
      const id = g?.id || g?.game_id || g?.game_uid;
      if (id && !map.has(id)) map.set(id, g);
    });
    (initData?.popular_games || []).forEach((g) => {
      const id = g?.id || g?.game_id || g?.game_uid;
      if (id && !map.has(id)) map.set(id, g);
    });
    (categories || []).forEach((cat) => {
      (cat?.games || []).forEach((g) => {
        const id = g?.id || g?.game_id || g?.game_uid;
        if (id && !map.has(id)) map.set(id, g);
      });
    });
    return Array.from(map.values());
  }, [debouncedQuery, initData, categories]);

  // Filter category games
  const currentCategory = useMemo(() => {
    return categories.find((c) => c.key === activeCategoryKey) || categories[0];
  }, [categories, activeCategoryKey]);

  const displayedGames = useMemo(() => {
    if (debouncedQuery) {
      const q = debouncedQuery.toLowerCase();
      const localMatches = allLocalGames.filter((g) => (g.name || '').toLowerCase().includes(q));
      const seen = new Set(localMatches.map((g) => String(g.id || g.game_id || g.game_uid)));
      const combined = [...localMatches];

      searchApiGames.forEach((g) => {
        const id = String(g.id || g.game_id || g.game_uid);
        if (!seen.has(id)) {
          seen.add(id);
          combined.push(g);
        }
      });
      return combined;
    }

    if (activeCategoryKey === 'hot' && initData?.featured_games?.length > 0) {
      return initData.featured_games;
    }

    return currentCategory?.games || [];
  }, [debouncedQuery, allLocalGames, searchApiGames, activeCategoryKey, initData, currentCategory]);

  const visibleGamesToRender = useMemo(() => {
    return displayedGames.slice(0, homeVisibleGamesCount);
  }, [displayedGames, homeVisibleGamesCount]);

  // Fast O(1) Favorites shelf resolver
  const favoriteGamesList = useMemo(() => {
    if (favorites.length === 0) return [];
    const list = [];
    const seen = new Set();
    const addIfFav = (game) => {
      if (!game) return;
      const id = String(game.id || game.game_id || game.game_uid);
      if (id && favoritesSet.has(id) && !seen.has(id)) {
        seen.add(id);
        list.push(game);
      }
    };
    (initData?.featured_games || []).forEach(addIfFav);
    (initData?.popular_games || []).forEach(addIfFav);
    (categories || []).forEach((c) => (c?.games || []).forEach(addIfFav));
    return list;
  }, [favorites.length, favoritesSet, initData, categories]);

  // Memoized provider navigation handler
  const handleSelectProvider = useCallback((brandId) => {
    navigate(`/all-games?brand_id=${brandId}`);
  }, [navigate]);

  // Handle "See More" category selection from shelves under Hot Game
  const handleSelectCategoryFromShelf = useCallback((catKey) => {
    setActiveCategoryKey(catKey);
    setSearchQuery('');
    setDebouncedQuery('');
    setTimeout(() => {
      const el = document.getElementById('category-nav-section') || document.getElementById('categoryContentShelf');
      if (el) {
        const yOffset = -70;
        const y = el.getBoundingClientRect().top + window.pageYOffset + yOffset;
        window.scrollTo({ top: y, behavior: 'smooth' });
      }
    }, 50);
  }, []);

  // Line-by-Line Category Shelves (Slot, Crash, Table, Casino) - ONLY shown when 'Hot Game' is selected
  // Sport is strictly excluded
  const hotCategoryShelves = useMemo(() => {
    if (activeCategoryKey !== 'hot' || debouncedQuery) return [];

    const targetCategoriesOrder = [
      { keys: ['slots', 'slot'], titleBn: 'স্লট', titleEn: 'Slots', defaultIcon: '<i class="fa-solid fa-gem text-amber-400"></i>' },
      { keys: ['crash'], titleBn: 'ক্র্যাশ', titleEn: 'Crash', defaultIcon: '<i class="fa-solid fa-rocket text-cyan-400"></i>' },
      { keys: ['table'], titleBn: 'টেবিল গেম', titleEn: 'Table', defaultIcon: '<i class="fa-solid fa-trophy text-yellow-400"></i>' },
      { keys: ['casino', 'live_casino', 'live'], titleBn: 'ক্যাসিনো', titleEn: 'Casino', defaultIcon: '<i class="fa-solid fa-dice text-purple-400"></i>' },
    ];

    const result = [];
    targetCategoriesOrder.forEach((target) => {
      const cat = categories.find((c) => {
        const k = (c.key || '').toLowerCase();
        return target.keys.includes(k);
      });

      if (cat && Array.isArray(cat.games) && cat.games.length > 0) {
        result.push({
          ...cat,
          displayIcon: cat.icon || target.defaultIcon,
          displayTitleBn: cat.name_bn || target.titleBn,
          displayTitleEn: cat.name_en || target.titleEn,
        });
      }
    });

    return result;
  }, [activeCategoryKey, debouncedQuery, categories]);

  return (
    <div className="home-page-container">
      {/* 1. Hero Image Slider Carousel (Isolated Re-render) */}
      <HeroSlider sliders={sliders} t={t} />

      {/* 2. Ticker Notification Bar */}
      <div className="ticker-wrapper">
        <div className="ticker-bar">
          <div className="ticker-live-badge">
            <span className="ticker-live-pulse"></span>
            <i className="fa-solid fa-bullhorn" style={{ color: '#020617' }}></i>
            <span>{t('নোটিশ', 'NOTICE')}</span>
          </div>
          <div className="ticker-container">
            <div className="ticker-content">
              {announcements.length > 0 ? (
                <>
                  {announcements.map((ann, idx) => (
                    <React.Fragment key={`ann-1-${idx}`}>
                      <span className="ticker-item">
                        <i className="fa-solid fa-volume-high" style={{ color: '#fbbf24', marginRight: '6px' }}></i>
                        {t(ann.text_bn, ann.text_en)}
                      </span>
                      <span className="ticker-separator">✦</span>
                    </React.Fragment>
                  ))}
                  {announcements.map((ann, idx) => (
                    <React.Fragment key={`ann-2-${idx}`}>
                      <span className="ticker-item">
                        <i className="fa-solid fa-volume-high" style={{ color: '#fbbf24', marginRight: '6px' }}></i>
                        {t(ann.text_bn, ann.text_en)}
                      </span>
                      <span className="ticker-separator">✦</span>
                    </React.Fragment>
                  ))}
                </>
              ) : (
                <span className="ticker-item">
                  <i className="fa-solid fa-volume-high" style={{ color: '#fbbf24', marginRight: '6px' }}></i>
                  {t(
                    `${initData?.settings?.site_name || 'Platform'}-এ স্বাগতম! সেরা গেমিং অভিজ্ঞতা, সর্বোচ্চ নিরাপত্তা ও ২৪/৭ লাইভ সাপোর্ট উপভোগ করুন।`,
                    `Welcome to ${initData?.settings?.site_name || 'Platform'}! Enjoy premium gaming, 24/7 support & instant cashout.`
                  )}
                </span>
              )}
            </div>
          </div>
        </div>
      </div>

      {/* 3. Search & Game Categories */}
      <div className="categories-nav-wrapper" id="category-nav-section">
        <div className="categories-scroll-container" id="category-menu">
          {categories.map((cat) => (
            <div
              key={cat.key}
              data-key={cat.key}
              className={`category-pill ${activeCategoryKey === cat.key && !debouncedQuery ? 'active' : ''}`}
              onClick={() => {
                setActiveCategoryKey(cat.key);
                if (searchQuery) setSearchQuery('');
              }}
            >
              <span dangerouslySetInnerHTML={{ __html: cat.icon || '<i class="fa-solid fa-gamepad"></i>' }} />
              <span>{t(cat.name_bn, cat.name_en)}</span>
            </div>
          ))}
        </div>
      </div>

      {/* 4. Real-time Live Search Bar & All Games Option */}
      <div className="home-search-controls-bar">
        <div className="home-search-input-box">
          <i className="fa-solid fa-magnifying-glass search-icon"></i>
          <input
            type="text"
            placeholder={t('গেমের নাম দিয়ে খুঁজুন...', 'Search games by name...')}
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
          />
          {searchQuery && (
            <button
              type="button"
              className="home-search-clear-btn"
              onClick={() => setSearchQuery('')}
              title={t('মুছুন', 'Clear search')}
            >
              ✕
            </button>
          )}
        </div>

        <Link to="/all-games" className="home-all-games-btn" id="all-games-nav-btn">
          <i className="fa-solid fa-cubes"></i>
          <span>{t('All Games', 'All Games')}</span>
          <i className="fa-solid fa-chevron-right" style={{ fontSize: '9px', opacity: 0.7 }}></i>
        </Link>
      </div>

      {/* 5. Game Shelf / Games Grid */}
      <div className="game-section-shelf" id="categoryContentShelf">
        <div className="shelf-header">
          <div className="shelf-title">
            {debouncedQuery ? (
              <>
                <i className="fa-solid fa-magnifying-glass" style={{ color: '#fbbf24' }}></i>
                <span>{t('সার্চ ফলাফল:', 'Search results:')} "{debouncedQuery}"</span>
              </>
            ) : (
              <>
                <span dangerouslySetInnerHTML={{ __html: currentCategory?.icon || '<i class="fa-solid fa-gamepad text-amber-400"></i>' }} />
                <span>{t(currentCategory?.name_bn, currentCategory?.name_en) || t('গেম লাইব্রেরি', 'Games Library')}</span>
              </>
            )}
          </div>
          <span className="text-[10px] text-emerald-400 font-bold" id="categoryItemsCounter">
            {debouncedQuery ? `${displayedGames.length} ${t('গেম', 'Games')}` : 'Explore'}
          </span>
        </div>

        {isSearchingApi && displayedGames.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '30px 20px', color: '#94a3b8', fontSize: '13px' }}>
            <span>{t('অনুসন্ধান করা হচ্ছে...', 'Searching games...')}</span>
          </div>
        ) : displayedGames.length > 0 ? (
          <>
            <div className="game-grid-container">
              {visibleGamesToRender.map((game, idx) => {
                const gId = game.id || game.game_id || game.game_uid;
                const isFav = favoritesSet.has(String(gId));
                const isHotCategory = activeCategoryKey === 'hot' && !debouncedQuery;
                return (
                  <GameCard
                    key={`homegame-${gId}`}
                    game={game}
                    isFav={isFav}
                    onLaunch={handleLaunchGame}
                    onToggleFav={handleToggleFavorite}
                    showHotBadge={isHotCategory && Boolean(game.is_hot)}
                    priority={idx < 8}
                  />
                );
              })}
            </div>
            {displayedGames.length > visibleGamesToRender.length && (
              <div style={{ textAlign: 'center', marginTop: '14px' }}>
                <button
                  type="button"
                  onClick={() => setHomeVisibleGamesCount((prev) => prev + 36)}
                  style={{
                    background: 'linear-gradient(135deg, rgba(251, 191, 36, 0.18), rgba(245, 158, 11, 0.08))',
                    border: '1px solid rgba(251, 191, 36, 0.35)',
                    color: 'var(--brand-primary, #ffd700)',
                    padding: '9px 22px',
                    borderRadius: '10px',
                    fontSize: '12px',
                    fontWeight: '700',
                    cursor: 'pointer',
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '8px',
                  }}
                >
                  <i className="fa-solid fa-angles-down"></i>
                  <span>{t('আরও গেম দেখুন', 'Load More Games')} ({displayedGames.length - visibleGamesToRender.length} {t('টি বাকি', 'remaining')})</span>
                </button>
              </div>
            )}
          </>
        ) : (
          <div
            style={{
              textAlign: 'center',
              padding: '40px 20px',
              background: 'var(--surface-card, #0f172a)',
              borderRadius: '12px',
              border: '1px dashed var(--border-subtle, #334155)',
              margin: '0 12px',
            }}
          >
            <div style={{ fontSize: '32px', marginBottom: '6px', color: 'var(--brand-primary, #fbbf24)' }}>
              <i className="fa-solid fa-gamepad"></i>
            </div>
            <div style={{ color: 'var(--brand-primary, #ffd700)', fontSize: '13px', fontWeight: 'bold' }}>
              {debouncedQuery ? t('কোনো গেম খুঁজে পাওয়া যায়নি', 'No games found') : t('শীঘ্রই নতুন গেম আসছে', 'Games Coming Soon')}
            </div>
            <div style={{ color: '#94a3b8', fontSize: '11px', marginTop: '4px' }}>
              {debouncedQuery
                ? t('অন্য কোনো গেমের নাম লিখে পুনরায় চেষ্টা করুন।', 'Please try searching with a different name.')
                : t('এই ক্যাটাগরিতে বর্তমানে কোনো গেম খুঁজে পাওয়া যায়নি।', 'No games found under this category.')}
            </div>
          </div>
        )}
      </div>

      {/* 5b. Favorites Section (Memoized O(1) lookup) */}
      {!searchQuery && (
        <div className="game-section-shelf" id="favoritesGamesShelf" style={{ background: 'var(--bg-main, #070b18)' }}>
          <div className="shelf-header">
            <div className="shelf-title">
              <i className="fa-solid fa-star" style={{ color: '#fbbf24' }}></i>
              <span>{t('আমার প্রিয় গেম', 'Favorites')}</span>
            </div>
            <span style={{ fontSize: '10px', color: '#94a3b8' }} id="favCountBadge">
              {favorites.length} {t('সংরক্ষিত', 'Saved')}
            </span>
          </div>
          <div className="shelf-scroll-row" id="favoritesContainer">
            {favoriteGamesList.length > 0 ? (
              favoriteGamesList.map((game) => (
                <GameCard
                  key={`fav-${game.id}`}
                  game={game}
                  isFav={true}
                  onLaunch={handleLaunchGame}
                  onToggleFav={handleToggleFavorite}
                />
              ))
            ) : (
              <div
                style={{
                  width: '100%',
                  textAlign: 'center',
                  padding: '30px 15px',
                  background: 'var(--surface-card, #0f172a)',
                  borderRadius: '12px',
                  border: '1px dashed var(--border-subtle, #334155)',
                }}
              >
                <div style={{ fontSize: '28px', marginBottom: '4px', color: 'var(--brand-primary, #fbbf24)' }}>
                  <i className="fa-solid fa-star"></i>
                </div>
                <div style={{ color: 'var(--brand-primary, #ffd700)', fontSize: '13px', fontWeight: 'bold', marginBottom: '3px' }}>
                  {t('কোনো প্রিয় গেম নেই', 'No Favorite Games')}
                </div>
                <div style={{ color: 'var(--text-muted, #94a3b8)', fontSize: '11px' }}>
                  {t('যেকোনো গেমের হার্ট বাটনে ক্লিক করে প্রিয় তালিকায় যুক্ত করুন।', 'Click the heart icon on any game card to add it to your favorites.')}
                </div>
              </div>
            )}
          </div>
        </div>
      )}

      {/* 6. Popular Games Shelf */}
      {popularGames.length > 0 && !searchQuery && (
        <div className="game-section-shelf" id="popularGamesShelf" style={{ background: 'var(--bg-main, #0b1329)' }}>
          <div className="shelf-header">
            <div className="shelf-title">
              <i className="fa-solid fa-crown" style={{ color: '#fbbf24' }}></i>
              <span>{t('জনপ্রিয় গেম', 'Popular Games')}</span>
            </div>
            <span style={{ fontSize: '10px', color: '#fbbf24', fontWeight: 600 }}>
              {t('টপ চয়েস', 'Top Choice')}
            </span>
          </div>
          <div className="shelf-scroll-row" id="popularGamesContainer">
            {popularGames.map((game) => {
              const gId = game.id || game.game_id || game.game_uid;
              const isFav = favoritesSet.has(String(gId));
              return (
                <GameCard
                  key={`pop-${gId}`}
                  game={game}
                  isFav={isFav}
                  onLaunch={handleLaunchGame}
                  onToggleFav={handleToggleFavorite}
                />
              );
            })}
          </div>
        </div>
      )}

      {/* 6b. Line-by-Line Category Shelves (Slot, Crash, Table, Casino) - ONLY shown when 'Hot Game' is selected */}
      {activeCategoryKey === 'hot' && !searchQuery && hotCategoryShelves.map((cat) => (
        <div
          key={`hot-shelf-${cat.key}`}
          className="game-section-shelf"
          id={`shelf-cat-${cat.key}`}
          style={{ background: 'var(--bg-main, #0b1329)' }}
        >
          <div className="shelf-header">
            <div className="shelf-title">
              <span dangerouslySetInnerHTML={{ __html: cat.displayIcon }} />
              <span>{t(cat.displayTitleBn, cat.displayTitleEn)}</span>
            </div>
            <button
              type="button"
              onClick={() => handleSelectCategoryFromShelf(cat.key)}
              className="shelf-action-btn"
              title={`${t('সি মোর', 'See More')} ${t(cat.displayTitleBn, cat.displayTitleEn)}`}
            >
              <span>{t('সি মোর', 'See More')}</span>
              <i className="fa-solid fa-chevron-right" style={{ fontSize: '9px' }}></i>
            </button>
          </div>
          <div className="shelf-scroll-row" id={`shelfRow-${cat.key}`}>
            {(cat.games || []).map((game) => {
              const gId = game.id || game.game_id || game.game_uid;
              const isFav = favoritesSet.has(String(gId));
              return (
                <GameCard
                  key={`shelf-${cat.key}-${gId}`}
                  game={game}
                  isFav={isFav}
                  onLaunch={handleLaunchGame}
                  onToggleFav={handleToggleFavorite}
                />
              );
            })}
          </div>
        </div>
      ))}

      {/* 7. Game Providers Continuous Infinite Auto-Scrolling Marquee (Memoized) */}
      <ProvidersMarquee
        providers={providers}
        onSelectProvider={handleSelectProvider}
        t={t}
      />

      {/* 8. Special Offers & Referral Slider (Isolated Re-render) */}
      <div className="referral-section">
        <div className="referral-title">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="#ffd700" className="svg-icon">
            <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
          </svg>
          <span>{t('বিশেষ অফার ও রেফার প্রোগ্রাম', 'Special Offers & Referral Slider')}</span>
        </div>

        <FooterSlider footerSliders={footerSliders} t={t} />

        <div className="referral-details">
          {t(
            'আমাদের রেফার প্রোগ্রামের মাধ্যমে আপনার বন্ধুদের আমন্ত্রণ জানান এবং প্রতি রেফারে আকর্ষণীয় ক্যাশ বোনাস জিতে নিন। কোনো ডিপোজিট ছাড়াই অতিরিক্ত আয়ের সুবর্ণ সুযোগ! এছাড়া আমাদের ওয়েবসাইটের মাধ্যমে আপনি ঘরে বসেই নিরাপদে সব ধরনের লাইভ খেলা, ক্যাসিনো এবং স্লট গেম উপভোগ করতে পারবেন।',
            'Invite your friends through our referral program and win exciting cash bonuses for every referral. A great opportunity for extra income without any deposit!'
          )}
        </div>
      </div>

      {/* 9. Company Details & Trust Badges */}
      <div className="company-about-section">
        <div className="company-title">
          {initData?.settings?.company_title_en || initData?.site_settings?.site_title || `${initData?.settings?.site_name || 'Platform'} Bangladesh Premier Gaming`}
        </div>
        <div className="company-desc">
          {t(
            `${initData?.settings?.site_name || 'Platform'} হলো বাংলাদেশের শীর্ষস্থানীয় অনলাইন গেমিং ও এন্টারটেইনমেন্ট প্ল্যাটফর্ম। আমরা নিশ্চিত করি ১০০% বিশ্বস্ততা, দ্রুততম ডিপোজিট ও উইথড্র, এবং ২৪/৭ বন্ধুত্বপূর্ণ কাস্টমার সাপোর্ট। আমাদের সাথে নিরাপদ ও দায়িত্বশীলভাবে গেম খেলুন।`,
            `${initData?.settings?.site_name || 'Platform'} is Bangladesh's leading online gaming and entertainment platform, delivering top security, fast deposits & cashouts, and 24/7 customer assistance.`
          )}
        </div>
        <div className="trust-badges">
          <span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="#00ffcc" className="svg-icon">
              <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
            </svg>
            {t('১০০% নিরাপদ লেনদেন', '100% Secure Transaction')}
          </span>
          <span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="#00ffcc" className="svg-icon">
              <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
            </svg>
            {t('২৪/৭ লাইভ সাপোর্ট', '24/7 Live Support')}
          </span>
          <span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="#00ffcc" className="svg-icon">
              <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
            </svg>
            {t('দ্রুত পেমেন্ট', 'Fast Payment')}
          </span>
        </div>
      </div>
    </div>
  );
}
