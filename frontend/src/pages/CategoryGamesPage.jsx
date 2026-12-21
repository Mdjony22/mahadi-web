import React, { useState, useEffect, useMemo } from 'react';
import { useParams, useSearchParams, Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';
import { api } from '../services/api';
import { GAME_IMAGE_PLACEHOLDER, resolveGameImageUrl } from '../utils/gameImage';

export default function CategoryGamesPage({ defaultCategory }) {
  const { category: catParam, vendor: routeVendor } = useParams();
  const [searchParams, setSearchParams] = useSearchParams();
  const { initData, user, openLoginModal, openGame, showToast, closeDialog } = useAuth();
  const { t } = useLang();
  const navigate = useNavigate();

  const effectiveCat = catParam || defaultCategory || 'slots';
  const vendorParam = routeVendor || searchParams.get('vendor') || 'all';
  const sortParam = searchParams.get('sort') || 'latest';
  const pageParam = Math.max(1, parseInt(searchParams.get('page') || '1', 10) || 1);

  const [activeBrandId, setActiveBrandId] = useState(vendorParam);
  const [sort, setSort] = useState(sortParam);
  const [currentPage, setCurrentPage] = useState(pageParam);

  const categories = initData?.categories || [];
  const providers = initData?.providers || [];

  const currentCategory = useMemo(() => {
    return categories.find((c) => c.key === effectiveCat) || {
      key: effectiveCat,
      name_en: effectiveCat.toUpperCase(),
      name_bn: effectiveCat.toUpperCase(),
      icon: '<i class="fa-solid fa-gamepad"></i>',
    };
  }, [categories, effectiveCat]);

  const localCategoryGames = useMemo(() => {
    if (activeBrandId === 'all' && currentCategory?.games?.length > 0) {
      return currentCategory.games;
    }
    return [];
  }, [currentCategory, activeBrandId]);

  const [gamesList, setGamesList] = useState(() => localCategoryGames);
  const [totalGames, setTotalGames] = useState(() => localCategoryGames.length);
  const [totalPages, setTotalPages] = useState(() => Math.ceil(localCategoryGames.length / 24) || 1);
  const [loading, setLoading] = useState(() => localCategoryGames.length === 0);
  const [favorites, setFavorites] = useState([]);
  const [searchQuery, setSearchQuery] = useState('');
  const [visibleCount, setVisibleCount] = useState(36);

  // Sync URL params if navigation changes category/vendor/sort/page
  useEffect(() => {
    setActiveBrandId(vendorParam);
    setSort(sortParam);
    setCurrentPage(pageParam);
  }, [effectiveCat, vendorParam, sortParam, pageParam]);

  // Keep gamesList synced if category changes and has local games
  useEffect(() => {
    if (activeBrandId === 'all' && currentCategory?.games?.length > 0 && currentPage === 1) {
      setGamesList(currentCategory.games);
      setTotalGames(currentCategory.games.length);
      setTotalPages(Math.ceil(currentCategory.games.length / 24) || 1);
      setLoading(false);
    }
  }, [currentCategory, activeBrandId, currentPage]);

  useEffect(() => {
    if (initData?.favorite_ids) {
      setFavorites(initData.favorite_ids);
    }
  }, [initData]);

  // Load games from API for this category & vendor
  useEffect(() => {
    let isCancelled = false;
    if (gamesList.length === 0) {
      setLoading(true);
    }

    const queryParams = {
      category_key: currentCategory.key,
      sort,
      limit: 0,
    };
    if (activeBrandId && activeBrandId !== 'all') {
      queryParams.brand_id = activeBrandId;
    }

    api.fetchApiGames(queryParams)
      .then((res) => {
        if (!isCancelled) {
          const rawGames = res?.games || [];
          if (rawGames.length > 0) {
            setGamesList(rawGames);
            setTotalGames(rawGames.length);
            setTotalPages(1);
          } else if (activeBrandId === 'all' && currentCategory?.games?.length > 0 && currentPage === 1) {
            setGamesList(currentCategory.games);
            setTotalGames(currentCategory.games.length);
            setTotalPages(Math.ceil(currentCategory.games.length / 24) || 1);
          } else {
            setGamesList([]);
            setTotalGames(0);
            setTotalPages(1);
          }
          setLoading(false);
        }
      })
      .catch((err) => {
        if (!isCancelled) {
          console.error('Error fetching category games:', err);
          if (activeBrandId === 'all' && currentCategory?.games?.length > 0) {
            setGamesList(currentCategory.games);
            setTotalGames(currentCategory.games.length);
            setTotalPages(Math.ceil(currentCategory.games.length / 24) || 1);
          } else {
            setGamesList([]);
            setTotalGames(0);
          }
          setLoading(false);
        }
      });

    return () => {
      isCancelled = true;
    };
  }, [currentCategory.key, activeBrandId, sort, currentPage]);

  const handleProviderSelect = (brandId) => {
    setActiveBrandId(brandId);
    setCurrentPage(1);
    const newParams = new URLSearchParams(searchParams);
    if (brandId === 'all') {
      newParams.delete('vendor');
    } else {
      newParams.set('vendor', brandId);
    }
    newParams.set('page', '1');
    setSearchParams(newParams);
  };

  const handleSortChange = (newSort) => {
    setSort(newSort);
    setCurrentPage(1);
    const newParams = new URLSearchParams(searchParams);
    newParams.set('sort', newSort);
    newParams.set('page', '1');
    setSearchParams(newParams);
  };

  const handlePageChange = (p) => {
    setCurrentPage(p);
    const newParams = new URLSearchParams(searchParams);
    newParams.set('page', String(p));
    setSearchParams(newParams);
    window.scrollTo({ top: 120, behavior: 'smooth' });
  };

  const handleLaunchGame = async (gameId, gameName, gameMeta = {}) => {
    if (!user) {
      showToast('error', t('গেমটি খেলতে আপনার অ্যাকাউন্টে লগইন করুন।', 'Please login to your account to play this game.'), t('সংযোগ ব্যর্থ হয়েছে', 'Connection Failed'), { action: 'login' });
      return;
    }

    try {
      showToast('game_launch', gameName || t('গেম চালু হচ্ছে...', 'Launching game...'), gameName, { isGameLaunch: true, gameName, duration: 15000 });
      const res = await api.launchGame(gameId, {
        game_name: gameName,
        brand_id: gameMeta.brand_id ?? (activeBrandId !== 'all' ? activeBrandId : null),
        game_uid: gameMeta.game_uid ?? gameId,
        thumbnail: gameMeta.thumbnail || null,
        from_api: Boolean(gameMeta.from_api),
      });
      if (res && res.success && res.launchUrl) {
        closeDialog();
        openGame(res.launchUrl, gameName || res.game?.name || 'Game', false);
      } else {
        showToast('error', res?.message || t('গেম সংযোগ ব্যর্থ হয়েছে', 'Failed to connect'));
      }
    } catch (err) {
      showToast('error', err.data?.message || err.message || t('গেম চালু করতে সমস্যা হয়েছে', 'Game launch failed'));
    }
  };

  const handleToggleFavorite = async (e, gameId) => {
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
  };

  const filteredGames = useMemo(() => {
    if (!searchQuery.trim()) return gamesList;
    const q = searchQuery.toLowerCase().trim();
    return gamesList.filter((g) => (g.name || '').toLowerCase().includes(q));
  }, [gamesList, searchQuery]);

  // Reset progressive render window whenever filter or category changes
  useEffect(() => {
    setVisibleCount(36);
  }, [effectiveCat, activeBrandId, sort, searchQuery]);

  const renderedGames = useMemo(() => {
    return filteredGames.slice(0, visibleCount);
  }, [filteredGames, visibleCount]);

  const selectedProvider = providers.find((p) => p.brand_id === activeBrandId);

  return (
    <div style={{ minHeight: '85vh', paddingBottom: '90px', background: 'var(--bg-main, #080c18)' }}>
      {/* Top Header */}
      <div
        style={{
          background: 'var(--surface-card, #0f172a)',
          padding: '12px 14px',
          borderBottom: '1.5px solid var(--border-subtle, rgba(255,215,0,0.25))',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          flexWrap: 'wrap',
          gap: '10px',
        }}
      >
        <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
          <Link
            to="/"
            style={{
              background: 'rgba(255,215,0,0.12)',
              color: 'var(--brand-primary, #ffd700)',
              border: '1px solid var(--border-subtle, rgba(255,215,0,0.4))',
              borderRadius: '8px',
              padding: '6px 12px',
              fontSize: '12px',
              fontWeight: 800,
              textDecoration: 'none',
              display: 'inline-flex',
              alignItems: 'center',
              gap: '5px',
            }}
          >
            <i className="fa-solid fa-arrow-left"></i>
            <span>{t('লবি', 'Lobby')}</span>
          </Link>
          <h1
            style={{
              color: 'var(--brand-primary, #ffd700)',
              fontSize: '16px',
              fontWeight: 800,
              margin: 0,
              display: 'flex',
              alignItems: 'center',
              gap: '6px',
            }}
          >
            <span dangerouslySetInnerHTML={{ __html: currentCategory.icon || '<i class="fa-solid fa-gamepad"></i>' }} />
            <span>{t(currentCategory.name_bn, currentCategory.name_en)}</span>
          </h1>
        </div>

        {/* Sort Select */}
        <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
          <label style={{ color: 'var(--text-muted, #94a3b8)', fontSize: '11px', fontWeight: 700 }}>
            {t('সর্ট:', 'Sort:')}
          </label>
          <select
            value={sort}
            onChange={(e) => handleSortChange(e.target.value)}
            style={{
              padding: '6px 10px',
              fontSize: '11px',
              background: 'var(--surface-subcard, #1e293b)',
              color: 'var(--brand-primary, #ffd700)',
              border: '1px solid var(--border-subtle, rgba(255,215,0,0.3))',
              borderRadius: '8px',
              outline: 'none',
              fontWeight: 800,
              cursor: 'pointer',
            }}
          >
            <option value="latest">{t('লেটেস্ট', 'Latest')}</option>
            <option value="favorite">{t('প্রিয় গেম', 'Favorite')}</option>
            <option value="az">{t('নামানুসারে (ক-য)', 'A to Z')}</option>
          </select>
        </div>
      </div>

      {/* Provider Selector Row */}
      <div
        style={{
          background: 'var(--bg-main, #0b1329)',
          padding: '10px 12px',
          borderBottom: '1px solid var(--border-subtle, rgba(255,255,255,0.06))',
        }}
      >
        <div
          style={{
            display: 'flex',
            gap: '10px',
            overflowX: 'auto',
            scrollbarWidth: 'none',
            paddingBottom: '4px',
            alignItems: 'center',
          }}
        >
          {/* ALL Providers Pill */}
          <button
            type="button"
            onClick={() => handleProviderSelect('all')}
            style={{ background: 'none', border: 'none', padding: 0, cursor: 'pointer', flexShrink: 0 }}
            title="All Providers"
          >
            <div
              style={{
                width: '72px',
                minWidth: '72px',
                height: '48px',
                background: 'var(--surface-card, #1e293b)',
                border: activeBrandId === 'all' ? '1.5px solid var(--brand-primary, #ffd700)' : '1.5px solid var(--border-subtle, rgba(255,255,255,0.1))',
                borderRadius: '10px',
                display: 'flex',
                flexDirection: 'column',
                alignItems: 'center',
                justifyContent: 'center',
                padding: '4px',
                boxShadow: activeBrandId === 'all' ? '0 0 12px rgba(255,215,0,0.5)' : 'none',
                transition: 'all 0.2s',
              }}
            >
              <i className="fa-solid fa-cubes" style={{ color: '#fbbf24', fontSize: '13px' }}></i>
              <span style={{ fontSize: '9.5px', fontWeight: 800, color: activeBrandId === 'all' ? '#ffd700' : '#cbd5e1', marginTop: '2px' }}>
                ALL
              </span>
            </div>
          </button>

          {/* Providers */}
          {providers.map((prov) => {
            const isSelected = activeBrandId === prov.brand_id;
            return (
              <button
                key={prov.brand_id || prov.id}
                type="button"
                onClick={() => handleProviderSelect(prov.brand_id)}
                style={{ background: 'none', border: 'none', padding: 0, cursor: 'pointer', flexShrink: 0 }}
                title={prov.name}
              >
                <div
                  style={{
                    width: '78px',
                    minWidth: '78px',
                    height: '48px',
                    background: 'var(--surface-card, #1e293b)',
                    border: isSelected ? '1.5px solid var(--brand-primary, #ffd700)' : '1.5px solid var(--border-subtle, rgba(255,255,255,0.1))',
                    borderRadius: '10px',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    padding: '4px',
                    boxShadow: isSelected ? '0 0 12px rgba(255,215,0,0.55)' : 'none',
                    transition: 'all 0.2s',
                    overflow: 'hidden',
                  }}
                >
                  {prov.logo ? (
                    <img
                      src={resolveGameImageUrl(prov.logo)}
                      alt={prov.name}
                      style={{ maxWidth: '100%', maxHeight: '100%', objectFit: 'contain' }}
                      onError={(e) => {
                        e.target.style.display = 'none';
                      }}
                    />
                  ) : (
                    <div style={{ fontSize: '10px', fontWeight: 800, color: isSelected ? '#ffd700' : '#cbd5e1', textAlign: 'center' }}>
                      {prov.name}
                    </div>
                  )}
                </div>
              </button>
            );
          })}
        </div>
      </div>

      {/* Filter Info Bar */}
      <div style={{ padding: '10px 14px 6px', display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
        <div style={{ fontSize: '12px', fontWeight: 800, color: 'var(--text-main, #cbd5e1)', display: 'flex', alignItems: 'center', gap: '6px' }}>
          <i className="fa-solid fa-gamepad" style={{ color: '#fbbf24' }}></i>
          <span>
            {selectedProvider ? selectedProvider.name : t('সকল গেম', 'All Available Games')}{' '}
            ({totalGames} {t('গেম', 'Games')})
          </span>
        </div>
        {selectedProvider && (
          <button
            onClick={() => handleProviderSelect('all')}
            style={{
              fontSize: '11px',
              color: '#ef4444',
              fontWeight: 700,
              background: 'rgba(239,68,68,0.1)',
              border: '1px solid rgba(239,68,68,0.3)',
              padding: '3px 8px',
              borderRadius: '6px',
              cursor: 'pointer',
              display: 'inline-flex',
              alignItems: 'center',
              gap: '4px',
            }}
          >
            <i className="fa-solid fa-xmark"></i>
            <span>{t('ফিল্টার মুছুন', 'Show All')}</span>
          </button>
        )}
      </div>

      {/* Search Input */}
      <div style={{ padding: '4px 12px 10px' }}>
        <div
          style={{
            display: 'flex',
            alignItems: 'center',
            background: 'var(--surface-card, #131b2e)',
            border: '1px solid var(--border-subtle, rgba(255, 255, 255, 0.1))',
            borderRadius: '10px',
            padding: '8px 14px',
            gap: '10px',
          }}
        >
          <i className="fa-solid fa-magnifying-glass" style={{ color: '#94a3b8', fontSize: '13px' }}></i>
          <input
            type="text"
            placeholder={t('গেমের নাম দিয়ে খুঁজুন...', 'Search games by name...')}
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            style={{
              background: 'transparent',
              border: 'none',
              outline: 'none',
              color: '#f8fafc',
              fontSize: '12.5px',
              width: '100%',
            }}
          />
        </div>
      </div>

      {/* Games Grid */}
      <div style={{ padding: '6px 12px 20px' }}>
        {loading && filteredGames.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '60px 20px' }}>
            <div
              style={{
                width: '45px',
                height: '45px',
                border: '4px solid rgba(255, 215, 0, 0.2)',
                borderTopColor: '#ffd700',
                borderRadius: '50%',
                margin: '0 auto 16px',
                animation: 'spin 1s linear infinite',
              }}
            ></div>
            <p style={{ color: '#94a3b8', fontSize: '13px' }}>{t('গেম লোড হচ্ছে...', 'Loading games...')}</p>
          </div>
        ) : filteredGames.length > 0 ? (
          <>
            <div className="game-grid-container">
              {renderedGames.map((game, idx) => {
                const gId = game.id || game.game_id || game.game_uid;
                const isFav = favorites.includes(gId);
                const thumb = resolveGameImageUrl(game.thumbnail || game.logo);

                return (
                  <div
                    key={`catgame-${gId}-${idx}`}
                    className="game-card game-item-card"
                    onClick={() => handleLaunchGame(gId, game.name, {
                      from_api: !game.id && Boolean(game.game_id || game.game_uid),
                      game_uid: game.game_uid || game.game_id || gId,
                      brand_id: game.brand_id || (activeBrandId !== 'all' ? activeBrandId : null),
                      thumbnail: thumb,
                    })}
                    role="button"
                    tabIndex={0}
                  >
                    <div className="game-thumbnail-wrapper">
                      <img
                        src={thumb}
                        alt={game.name}
                        loading={idx < 8 ? 'eager' : 'lazy'}
                        decoding="async"
                        referrerPolicy="no-referrer"
                        width="120"
                        height="120"
                        onError={(e) => {
                          e.currentTarget.onerror = null;
                          e.currentTarget.src = GAME_IMAGE_PLACEHOLDER;
                        }}
                      />
                      {effectiveCat === 'hot' && Boolean(game.is_hot) && (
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
                        handleToggleFavorite(e, gId);
                      }}
                      title={isFav ? 'Remove from favorites' : 'Add to favorites'}
                      type="button"
                    >
                      <i className="fa-solid fa-heart" style={{ color: isFav ? '#ef4444' : 'rgba(255,255,255,0.6)' }}></i>
                    </button>

                    <div
                      className="game-info-bottom"
                      onClick={() => handleLaunchGame(gId, game.name, {
                        from_api: !game.id && Boolean(game.game_id || game.game_uid),
                        game_uid: game.game_uid || game.game_id || gId,
                        brand_id: game.brand_id || (activeBrandId !== 'all' ? activeBrandId : null),
                        thumbnail: thumb,
                      })}
                    >
                      <div className="game-name">{game.name}</div>
                      <div className="game-provider-tag">{selectedProvider?.name || game.brand_id || 'Platform'}</div>
                    </div>
                  </div>
                );
              })}
            </div>

            {filteredGames.length > renderedGames.length && (
              <div style={{ textAlign: 'center', marginTop: '18px' }}>
                <button
                  type="button"
                  onClick={() => setVisibleCount((prev) => prev + 36)}
                  style={{
                    background: 'linear-gradient(135deg, rgba(251, 191, 36, 0.18), rgba(245, 158, 11, 0.08))',
                    border: '1px solid rgba(251, 191, 36, 0.35)',
                    color: 'var(--brand-primary, #ffd700)',
                    padding: '10px 24px',
                    borderRadius: '10px',
                    fontSize: '12px',
                    fontWeight: '700',
                    cursor: 'pointer',
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '8px',
                    boxShadow: '0 4px 12px rgba(0,0,0,0.3)',
                  }}
                >
                  <i className="fa-solid fa-angles-down"></i>
                  <span>{t('আরও গেম দেখুন', 'Load More Games')} ({filteredGames.length - renderedGames.length} {t('টি বাকি', 'remaining')})</span>
                </button>
              </div>
            )}

            {/* Pagination Controls */}
            {totalPages > 1 && (
              <div
                style={{
                  display: 'flex',
                  flexDirection: 'column',
                  alignItems: 'center',
                  justifyContent: 'center',
                  marginTop: '24px',
                  gap: '10px',
                }}
              >
                <div style={{ fontSize: '12px', fontWeight: 700, color: 'var(--text-muted, #94a3b8)' }}>
                  {t('পৃষ্ঠা', 'Page')} <span style={{ color: '#ffd700', fontWeight: 800 }}>{currentPage}</span> / {totalPages}
                </div>
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '6px', flexWrap: 'wrap' }}>
                  {currentPage > 1 && (
                    <button
                      onClick={() => handlePageChange(currentPage - 1)}
                      style={{
                        background: 'var(--surface-card, #1e293b)',
                        color: 'var(--brand-primary, #ffd700)',
                        border: '1px solid var(--border-subtle, rgba(255,215,0,0.3))',
                        borderRadius: '8px',
                        padding: '6px 14px',
                        fontSize: '12px',
                        fontWeight: 800,
                        cursor: 'pointer',
                      }}
                    >
                      ← {t('পূর্ববর্তী', 'Prev')}
                    </button>
                  )}

                  {Array.from({ length: Math.min(5, totalPages) }, (_, i) => {
                    const pageNum = Math.max(1, Math.min(totalPages - 4, currentPage - 2)) + i;
                    if (pageNum > totalPages) return null;
                    const isActive = pageNum === currentPage;
                    return (
                      <button
                        key={pageNum}
                        onClick={() => handlePageChange(pageNum)}
                        style={{
                          background: isActive ? 'linear-gradient(135deg, #ffd700, #ff9900)' : 'var(--surface-card, #1e293b)',
                          color: isActive ? '#000' : '#fff',
                          border: `1px solid ${isActive ? '#ffd700' : 'rgba(255,255,255,0.1)'}`,
                          borderRadius: '8px',
                          padding: '6px 11px',
                          fontSize: '12px',
                          fontWeight: 800,
                          cursor: 'pointer',
                        }}
                      >
                        {pageNum}
                      </button>
                    );
                  })}

                  {currentPage < totalPages && (
                    <button
                      onClick={() => handlePageChange(currentPage + 1)}
                      style={{
                        background: 'var(--surface-card, #1e293b)',
                        color: 'var(--brand-primary, #ffd700)',
                        border: '1px solid var(--border-subtle, rgba(255,215,0,0.3))',
                        borderRadius: '8px',
                        padding: '6px 14px',
                        fontSize: '12px',
                        fontWeight: 800,
                        cursor: 'pointer',
                      }}
                    >
                      {t('পরবর্তী', 'Next')} →
                    </button>
                  )}
                </div>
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
            }}
          >
            <div style={{ fontSize: '32px', marginBottom: '6px', color: 'var(--brand-primary, #fbbf24)' }}>
              <i className="fa-solid fa-gamepad"></i>
            </div>
            <div style={{ color: 'var(--brand-primary, #ffd700)', fontSize: '13px', fontWeight: 'bold' }}>
              {t('কোনো গেম পাওয়া যায়নি', 'No games found')}
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
