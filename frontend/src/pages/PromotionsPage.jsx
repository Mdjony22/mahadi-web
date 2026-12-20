import React, { useState, useEffect } from 'react';
import { useLang } from '../context/LangContext';
import { useAuth } from '../context/AuthContext';
import { api } from '../services/api';
import { Link } from 'react-router-dom';

export default function PromotionsPage() {
  const { t } = useLang();
  const { initData } = useAuth();
  const [promotions, setPromotions] = useState(() => {
    // If initData has sliders or banners, extract initial promo placeholders
    const promos = [];
    if (initData?.sliders && initData.sliders.length > 0) {
      initData.sliders.forEach((s) => {
        promos.push({
          id: `slider-${s.id}`,
          title_bn: s.title_bn || 'বিশেষ অফার',
          title_en: s.title_en || 'Special Offer',
          desc_bn: s.subtitle_bn || 'সেরা বোনাস ও দ্রুত ক্যাশআউট উপভোগ করুন',
          desc_en: s.subtitle_en || 'Enjoy best bonuses and instant cashout',
          banner_url: s.image_url,
          bonus_amount: '১০০%',
          category: 'welcome',
        });
      });
    }
    return promos;
  });
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    api.getPromotions()
      .then((res) => {
        if (res && res.success && res.promotions && res.promotions.length > 0) {
          setPromotions(res.promotions);
        }
      })
      .catch((err) => console.error('Failed to load promotions:', err))
      .finally(() => setLoading(false));
  }, []);

  return (
    <div style={{ padding: '16px 12px 90px', maxWidth: '500px', margin: '0 auto' }}>
      <div
        style={{
          fontSize: '20px',
          fontWeight: 'bold',
          color: 'var(--text-main, #fff)',
          marginBottom: '16px',
          textAlign: 'center',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          gap: '8px',
        }}
      >
        <i className="fa-solid fa-gift" style={{ color: '#ffd700' }}></i>
        <span>{t('সকল প্রমোশন ও অফার', 'All Promotions & Offers')}</span>
      </div>

      <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
        {promotions.length > 0 ? (
          promotions.map((promo) => (
            <div
              key={promo.id}
              style={{
                background: 'var(--surface-card, #1c1c1c)',
                border: '2px solid var(--border-subtle, rgba(255, 215, 0, 0.5))',
                borderRadius: '16px',
                overflow: 'hidden',
                boxShadow: 'var(--card-shadow, 0 8px 24px rgba(0, 0, 0, 0.5))',
              }}
            >
              <div style={{ width: '100%', height: '180px', background: 'var(--surface-subcard, #222)', overflow: 'hidden' }}>
                <img
                  src={promo.banner_url || '/images/promo-default.jpg'}
                  alt={t(promo.title_bn, promo.title_en)}
                  style={{ width: '100%', height: '100%', objectFit: 'cover' }}
                  onError={(e) => {
                    e.target.src = '/images/game-placeholder.jpg';
                  }}
                />
              </div>

              <div style={{ padding: '16px' }}>
                <div style={{ fontSize: '16.5px', fontWeight: 'bold', color: 'var(--brand-primary, #ffd700)', marginBottom: '8px' }}>
                  {t(promo.title_bn, promo.title_en)}
                </div>
                <div style={{ fontSize: '13px', color: 'var(--text-muted, #ccc)', lineHeight: 1.5, marginBottom: '14px' }}>
                  {t(promo.desc_bn, promo.desc_en)}
                </div>

                {promo.link_url?.startsWith('http') ? (
                  <a
                    href={promo.link_url}
                    target="_blank"
                    rel="noreferrer"
                    style={{
                      display: 'block',
                      width: '100%',
                      background: 'linear-gradient(145deg, var(--brand-secondary, #ff9900), var(--brand-primary, #ff5500))',
                      color: '#fff',
                      border: '1.5px solid var(--brand-primary, #ffd700)',
                      padding: '11px',
                      borderRadius: '10px',
                      fontWeight: 'bold',
                      fontSize: '13.5px',
                      textAlign: 'center',
                      textDecoration: 'none',
                      boxShadow: '0 5px 12px rgba(255, 128, 8, 0.4)',
                    }}
                  >
                    {t(promo.button_text_bn, promo.button_text_en) || t('অংশগ্রহণ করুন', 'Join Now')}
                  </a>
                ) : (
                  <Link
                    to={promo.link_url || '/deposit'}
                    style={{
                      display: 'block',
                      width: '100%',
                      background: 'linear-gradient(145deg, var(--brand-secondary, #ff9900), var(--brand-primary, #ff5500))',
                      color: '#fff',
                      border: '1.5px solid var(--brand-primary, #ffd700)',
                      padding: '11px',
                      borderRadius: '10px',
                      fontWeight: 'bold',
                      fontSize: '13.5px',
                      textAlign: 'center',
                      textDecoration: 'none',
                      boxShadow: '0 5px 12px rgba(255, 128, 8, 0.4)',
                    }}
                  >
                    {t(promo.button_text_bn, promo.button_text_en) || t('ডিপোজিট করুন', 'Deposit Now')}
                  </Link>
                )}
              </div>
            </div>
          ))
        ) : (
          <div style={{ textAlign: 'center', padding: '40px 20px', color: '#94a3b8', fontSize: '13px', background: 'var(--surface-card, #1c1c1c)', borderRadius: '14px' }}>
            {t('বর্তমানে কোনো সক্রিয় প্রমোশন নেই', 'No active promotions right now')}
          </div>
        )}
      </div>
    </div>
  );
}
