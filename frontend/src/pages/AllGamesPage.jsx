import React, { useState, useEffect, useMemo } from 'react';
import { useNavigate, useSearchParams } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';
import { api } from '../services/api';
import { GAME_IMAGE_PLACEHOLDER, resolveGameImageUrl } from '../utils/gameImage';

const dedupeProviderGames = (games) => {
  if (!Array.isArray(games) || games.length <= 1) return games || [];
  const seenUids = new Set();
  const seenNames = new Set();
  const unique = [];

  for (let i = 0; i < games.length; i++) {
    const g = games[i];
    if (!g) continue;

    const uid = String(g.game_uid || g.game_id || g.id || '').trim();
    const normName = String(g.name || '').trim().toLowerCase().replace(/\s+/g, ' ');

    if (uid && seenUids.has(uid)) continue;
    if (normName && seenNames.has(normName)) continue;

    if (uid) seenUids.add(uid);
    if (normName) seenNames.add(normName);
    unique.push(g);
  }

  return unique;
};

export default function AllGamesPage() {
  const { initData, user, openLoginModal, openGame, showToast, closeDialog } = useAuth();
  const { t } = useLang();
  const navigate = useNavigate();
  const [searchParams, setSearchParams] = useSearchParams();

  const [providerSearch, setProviderSearch] = useState('');
  const [selectedProvider, setSelectedProvider] = useState(null);
  const [providerGames, setProviderGames] = useState([]);
  const [gameSearch, setGameSearch] = useState('');
  const [loadingGames, setLoadingGames] = useState(false);
  const [favorites, setFavorites] = useState([]);
  const [visibleProviderCount, setVisibleProviderCount] = useState(30);
  const [visibleGamesCount, setVisibleGamesCount] = useState(24);

  const providers = useMemo(() => {
    return initData?.providers || [];
  }, [initData?.providers]);

  // Sync favorites from initData
  useEffect(() => {
    if (initData?.favorite_ids) {
      setFavorites(initData.favorite_ids);
    }
  }, [initData]);

  // Check if provider param is in URL (only update when brand_id actually changes)
  const selectedBrandId = selectedProvider?.brand_id ? String(selectedProvider.brand_id) : '';
  useEffect(() => {
    const brandParam = searchParams.get('brand_id');
    if (brandParam && providers.length > 0) {
      if (selectedBrandId === String(brandParam)) return;
      const found = providers.find((p) => String(p.brand_id) === String(brandParam));
      if (found) {
        setSelectedProvider(found);
      }
    } else if (!brandParam && selectedBrandId !== '') {
      setSelectedProvider(null);
    }
  }, [searchParams, providers, selectedBrandId]);

  // Fetch games once per selected brand_id and deduplicate O(n) with zero lag
  useEffect(() => {
    if (!selectedBrandId) {
      setProviderGames([]);
      setVisibleGamesCount(24);
      return;
    }

    let isMounted = true;
    setLoadingGames(true);
    setVisibleGamesCount(24);

    api.fetchApiGames({
      brand_id: selectedBrandId,
      limit: 0,
    })
      .then((res) => {
        if (isMounted) {
          setProviderGames(dedupeProviderGames(res?.games || []));
          setLoadingGames(false);
        }
      })
      .catch((err) => {
        if (isMounted) {
          console.error('Failed to load provider games:', err);
          setProviderGames([]);
          setLoadingGames(false);
        }
      });

    return () => {
      isMounted = false;
    };
  }, [selectedBrandId]);

  // Filter providers by search
  const filteredProviders = useMemo(() => {
    if (!providerSearch.trim()) return providers;
    const q = providerSearch.toLowerCase().trim();
    return providers.filter((p) => (p.name || '').toLowerCase().includes(q));
  }, [providers, providerSearch]);

  const displayedProviders = useMemo(() => {
    if (providerSearch.trim()) return filteredProviders;
    return filteredProviders.slice(0, visibleProviderCount);
  }, [filteredProviders, providerSearch, visibleProviderCount]);

  // Filter provider games by search
  const filteredGames = useMemo(() => {
    let list = providerGames;
    if (gameSearch.trim()) {
      const q = gameSearch.toLowerCase().trim();
      list = list.filter((g) => (g.name || '').toLowerCase().includes(q));
    }
    return list;
  }, [providerGames, gameSearch]);

  const displayedGames = useMemo(() => {
    if (gameSearch.trim()) return filteredGames;
    return filteredGames.slice(0, visibleGamesCount);
  }, [filteredGames, gameSearch, visibleGamesCount]);

  const handleSelectProvider = (prov) => {
    setSelectedProvider(prov);
    setGameSearch('');
    setSearchParams({ brand_id: prov.brand_id });
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  const handleBackToProviders = () => {
    setSelectedProvider(null);
    setProviderGames([]);
    setGameSearch('');
    setSearchParams({});
  };

  // Launch Game
  const handleLaunchGame = async (gameId, gameName, gameMeta = {}) => {
    if (!user) {
      showToast('error', t('গেমটি খেলতে আপনার অ্যাকাউন্টে লগইন করুন।', 'Please login to your account to play this game.'), t('সংযোগ ব্যর্থ হয়েছে', 'Connection Failed'), { action: 'login' });
      return;
    }

    try {
      showToast('game_launch', gameName || t('গেম চালু হচ্ছে...', 'Launching game...'), gameName, { isGameLaunch: true, gameName, duration: 15000 });
      const res = await api.launchGame(gameId, {
        game_name: gameName,
        brand_id: gameMeta.brand_id ?? selectedProvider?.brand_id,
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
  };

  // Toggle Favorite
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

  return (
    <div className="all-games-page-container">
      {/* Header */}
      <div className="all-games-header">
        <div className="all-games-header-left">
          <button
            type="button"
            className="all-games-back-btn"
            onClick={selectedProvider ? handleBackToProviders : () => navigate('/')}
            title={selectedProvider ? t('প্রোভাইডারে ফিরে যান', 'Back to Providers') : t('হোমে ফিরে যান', 'Back to Home')}
          >
            <i className="fa-solid fa-arrow-left"></i>
          </button>
          <h1 className="all-games-title">
            <i className="fa-solid fa-gamepad" style={{ color: '#fbbf24' }}></i>
            <span>
              {selectedProvider
                ? selectedProvider.name
                : t('সকল গেম প্রোভাইডার', 'All Game Providers')}
            </span>
          </h1>
        </div>
        <div className="all-games-count-badge">
          {selectedProvider
            ? `${filteredGames.length} ${t('গেম', 'Games')}`
            : `${filteredProviders.length} ${t('প্রোভাইডার', 'Providers')}`}
        </div>
      </div>

      {/* VIEW 1: All Providers Grid */}
      {!selectedProvider && (
        <>
          {/* Provider Search Bar */}
          <div className="providers-search-bar">
            <input
              type="text"
              placeholder={t('প্রোভাইডার খুঁজুন (যেমন PG Soft, JILI, Pragmatic...)', 'Search providers (e.g. PG Soft, JILI, Pragmatic...)')}
              value={providerSearch}
              onChange={(e) => setProviderSearch(e.target.value)}
            />
          </div>

          {filteredProviders.length > 0 ? (
            <>
              <div className="all-providers-grid">
                {displayedProviders.map((prov) => {
                  const gameCount = prov.game_count || 0;
                  return (
                    <div
                      key={`prov-${prov.id || prov.brand_id}`}
                      className="provider-full-card"
                      onClick={() => handleSelectProvider(prov)}
                    >
                      <div className="provider-full-logo-box">
                        {prov.logo ? (
                          <img
                            src={resolveGameImageUrl(prov.logo)}
                            alt={prov.name}
                            loading="lazy"
                            decoding="async"
                            onError={(e) => {
                              e.target.style.display = 'none';
                              if (e.target.nextSibling) {
                                e.target.nextSibling.style.display = 'flex';
                              }
                            }}
                          />
                        ) : null}
                        <div
                          className="provider-full-logo-placeholder"
                          style={{ display: prov.logo ? 'none' : 'flex' }}
                        >
                          <i className="fa-solid fa-cubes"></i>
                        </div>
                      </div>
                      <div className="provider-full-name">{prov.name}</div>
                      <div className="provider-full-count-badge">
                        <i className="fa-solid fa-gamepad" style={{ fontSize: '9px' }}></i>
                        <span>{gameCount} {t('গেম', 'Games')}</span>
                      </div>
                    </div>
                  );
                })}
              </div>

              {filteredProviders.length > visibleProviderCount && !providerSearch.trim() && (
                <div style={{ textAlign: 'center', marginTop: '16px', marginBottom: '24px' }}>
                  <button
                    type="button"
                    onClick={() => setVisibleProviderCount((prev) => prev + 30)}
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
                    <span>{t('আরও প্রোভাইডার দেখুন', 'Load More Providers')} ({filteredProviders.length - visibleProviderCount} {t('টি বাকি', 'remaining')})</span>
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
              }}
            >
              <i className="fa-solid fa-magnifying-glass" style={{ fontSize: '30px', color: '#fbbf24', marginBottom: '8px' }}></i>
              <p style={{ color: '#94a3b8', fontSize: '13px' }}>
                {t('কোনো প্রোভাইডার পাওয়া যায়নি', 'No providers match your search')}
              </p>
            </div>
          )}
        </>
      )}

      {/* VIEW 2: Selected Provider Games */}
      {selectedProvider && (
        <div>
          {/* Provider Banner & Search */}
          <div
            style={{
              background: 'linear-gradient(135deg, rgba(30, 41, 59, 0.9) 0%, rgba(15, 23, 42, 0.9) 100%)',
              border: '1px solid rgba(255, 215, 0, 0.25)',
              borderRadius: '14px',
              padding: '12px 14px',
              marginBottom: '14px',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              gap: '12px',
              boxShadow: '0 4px 14px rgba(0,0,0,0.4)',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
              {selectedProvider.logo ? (
                <img
                  src={resolveGameImageUrl(selectedProvider.logo)}
                  alt={selectedProvider.name}
                  style={{ maxHeight: '36px', maxWidth: '80px', objectFit: 'contain' }}
                  loading="lazy"
                  decoding="async"
                />
              ) : (
                <div
                  style={{
                    width: '36px',
                    height: '36px',
                    borderRadius: '8px',
                    background: 'rgba(255, 215, 0, 0.15)',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    color: '#ffd700',
                  }}
                >
                  <i className="fa-solid fa-cubes"></i>
                </div>
              )}
              <div>
                <div style={{ fontSize: '14px', fontWeight: 800, color: '#fff' }}>
                  {selectedProvider.name}
                </div>
                <div style={{ fontSize: '11px', color: '#10b981', fontWeight: 700 }}>
                  {loadingGames
                    ? t('গেম লোড হচ্ছে...', 'Loading games...')
                    : `${filteredGames.length} ${t('টি গেম উপলব্ধ', 'games available')}`}
                </div>
              </div>
            </div>

            <button
              onClick={handleBackToProviders}
              type="button"
              style={{
                background: 'rgba(255, 255, 255, 0.08)',
                border: '1px solid rgba(255, 255, 255, 0.15)',
                color: '#ffd700',
                padding: '6px 12px',
                borderRadius: '8px',
                fontSize: '11px',
                fontWeight: 700,
                cursor: 'pointer',
                display: 'inline-flex',
                alignItems: 'center',
                gap: '5px',
              }}
            >
              <i className="fa-solid fa-arrow-left"></i>
              <span>{t('সব প্রোভাইডার', 'All Providers')}</span>
            </button>
          </div>

          {/* Game Search Bar */}
          <div className="providers-search-bar">
            <input
              type="text"
              placeholder={t('এই প্রোভাইডারের গেম খুঁজুন...', 'Search games in this provider...')}
              value={gameSearch}
              onChange={(e) => setGameSearch(e.target.value)}
            />
          </div>

          {/* Games Loading Spinner */}
          {loadingGames && filteredGames.length === 0 ? (
            <div style={{ textAlign: 'center', padding: '60px 20px' }}>
              <div
                style={{
                  width: '42px',
                  height: '42px',
                  border: '3px solid rgba(255,215,0,0.2)',
                  borderTopColor: '#ffd700',
                  borderRadius: '50%',
                  margin: '0 auto 12px',
                  animation: 'spin 1s linear infinite',
                }}
              ></div>
              <p style={{ color: '#94a3b8', fontSize: '13px' }}>
                {t('গেমগুলো প্রস্তুত করা হচ্ছে...', 'Loading games...')}
              </p>
            </div>
          ) : filteredGames.length > 0 ? (
            <>
              <div className="game-grid-container">
                {displayedGames.map((game, idx) => {
                  const gId = game.id || game.game_id || game.game_uid;
                  const isFav = favorites.includes(gId);
                  const thumb = resolveGameImageUrl(game.thumbnail || game.logo);

                  return (
                    <div
                      key={`allgame-${gId}-${idx}`}
                      className="game-card game-item-card"
                      onClick={() => handleLaunchGame(gId, game.name, {
                        from_api: !game.id && Boolean(game.game_id || game.game_uid),
                        game_uid: game.game_uid || game.game_id || gId,
                        brand_id: game.brand_id || selectedProvider?.brand_id,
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
                          onError={(e) => {
                            e.currentTarget.onerror = null;
                            e.currentTarget.src = GAME_IMAGE_PLACEHOLDER;
                          }}
                          width="120"
                          height="120"
                        />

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
                    </div>
                  );
                })}
              </div>

              {filteredGames.length > visibleGamesCount && !gameSearch.trim() && (
                <div style={{ textAlign: 'center', marginTop: '16px', marginBottom: '24px' }}>
                  <button
                    type="button"
                    onClick={() => setVisibleGamesCount((prev) => prev + 24)}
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
                    <span>{t('আরও গেম দেখুন', 'Load More Games')} ({filteredGames.length - visibleGamesCount} {t('টি বাকি', 'remaining')})</span>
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
              }}
            >
              <i className="fa-solid fa-gamepad" style={{ fontSize: '32px', color: '#fbbf24', marginBottom: '8px' }}></i>
              <div style={{ color: '#ffd700', fontSize: '13px', fontWeight: 'bold' }}>
                {t('কোনো গেম খুঁজে পাওয়া যায়নি', 'No games found')}
              </div>
              <div style={{ color: '#94a3b8', fontSize: '11px', marginTop: '4px' }}>
                {t('অনুগ্রহ করে অন্য কোনো নাম দিয়ে সার্চ করুন', 'Please try a different search keyword')}
              </div>
            </div>
          )}
        </div>
      )}
    </div>
  );
}
