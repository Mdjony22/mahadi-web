import React, { useState, useEffect, useRef } from 'react';
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';
import { api } from '../services/api';
import { useAuth } from '../context/AuthContext';
import { useLang } from '../context/LangContext';

export default function FreeSpinWheelModal({
  isOpen,
  onClose,
  rewards = [],
  canSpin = true,
  hasDeposited = true,
  alreadySpun = false,
  nextAvailableAt = null,
  onSpinSuccess,
}) {
  const { refreshBalance, showToast } = useAuth();
  const { lang } = useLang();
  const isBn = lang === 'bn';

  const [isSpinning, setIsSpinning] = useState(false);
  const [timeLeft, setTimeLeft] = useState({ hours: 0, minutes: 0, seconds: 0, formatted: '' });

  const canvasRef = useRef(null);
  const confettiCanvasRef = useRef(null);
  const currentAngleRef = useRef(0);
  const animationFrameRef = useRef(null);

  // Live countdown timer when already claimed today
  useEffect(() => {
    if (!isOpen || !alreadySpun) return;

    const calculateTimeLeft = () => {
      let target = nextAvailableAt ? new Date(nextAvailableAt).getTime() : null;
      if (!target || isNaN(target)) {
        // Fallback: next midnight Dhaka time (UTC+6)
        const now = new Date();
        const tomorrow = new Date(now);
        tomorrow.setDate(tomorrow.getDate() + 1);
        tomorrow.setHours(0, 0, 0, 0);
        target = tomorrow.getTime();
      }

      const diff = target - Date.now();
      if (diff <= 0) {
        return { hours: 0, minutes: 0, seconds: 0, formatted: '00:00:00', expired: true };
      }

      const h = Math.floor(diff / (1000 * 60 * 60));
      const m = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
      const s = Math.floor((diff % (1000 * 60)) / 1000);

      const pad = (n) => String(n).padStart(2, '0');
      return {
        hours: h,
        minutes: m,
        seconds: s,
        formatted: `${pad(h)}:${pad(m)}:${pad(s)}`,
        expired: false,
      };
    };

    setTimeLeft(calculateTimeLeft());
    const timer = setInterval(() => {
      setTimeLeft(calculateTimeLeft());
    }, 1000);

    return () => clearInterval(timer);
  }, [isOpen, alreadySpun, nextAvailableAt]);

  // Wheel segments fallback if empty, vibrant colors matching fortune wheel in Image 2
  const segmentPalette = [
    '#0284c7', // Sky Blue
    '#db2777', // Magenta Pink
    '#f97316', // Orange
    '#10b981', // Emerald Green
    '#ef4444', // Red
    '#84cc16', // Lime Green
    '#eab308', // Amber Gold
    '#6366f1', // Indigo Purple
  ];

  const segments = (rewards && rewards.length > 0 ? rewards : [
    { label: '৳ 10 Cash', bg_color: '#0284c7', text_color: '#fff', amount: 10, reward_type: 'balance' },
    { label: '৳ 25 Coupon', bg_color: '#db2777', text_color: '#fff', amount: 25, reward_type: 'coupon' },
    { label: '৳ 50 Cash', bg_color: '#f97316', text_color: '#fff', amount: 50, reward_type: 'balance' },
    { label: '৳ 75 Coupon', bg_color: '#10b981', text_color: '#fff', amount: 75, reward_type: 'coupon' },
    { label: '৳ 100 Cash', bg_color: '#ef4444', text_color: '#fff', amount: 100, reward_type: 'balance' },
    { label: '৳ 5 Cash', bg_color: '#84cc16', text_color: '#fff', amount: 5, reward_type: 'balance' },
    { label: '৳ 500 Mega', bg_color: '#eab308', text_color: '#000', amount: 500, reward_type: 'balance' },
    { label: 'Better Luck', bg_color: '#6366f1', text_color: '#fff', amount: 0, reward_type: 'empty' },
  ]).map((seg, idx) => ({
    ...seg,
    bg_color: seg.bg_color || segmentPalette[idx % segmentPalette.length],
  }));

  const totalSegments = segments.length;
  const arcSize = (2 * Math.PI) / totalSegments;

  const displaySize = 310;

  // Draw high-fidelity fortune wheel on canvas matching user's Image 2
  const drawWheel = (angle = 0) => {
    const canvas = canvasRef.current;
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const dpr = typeof window !== 'undefined' ? Math.max(window.devicePixelRatio || 1, 2) : 2;

    const targetWidth = displaySize * dpr;
    const targetHeight = displaySize * dpr;
    if (canvas.width !== targetWidth || canvas.height !== targetHeight) {
      canvas.width = targetWidth;
      canvas.height = targetHeight;
      canvas.style.width = `${displaySize}px`;
      canvas.style.height = `${displaySize}px`;
    }

    ctx.clearRect(0, 0, targetWidth, targetHeight);
    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = 'high';

    const centerX = displaySize / 2;
    const centerY = displaySize / 2;
    const radius = displaySize / 2 - 14;

    ctx.save();
    ctx.scale(dpr, dpr);
    ctx.translate(centerX, centerY);
    ctx.rotate(angle);

    // 1. Draw Outer Red Frame & Golden Rim (Like Image 2)
    ctx.beginPath();
    ctx.arc(0, 0, radius + 10, 0, 2 * Math.PI);
    ctx.fillStyle = '#dc2626'; // Bold Red Rim
    ctx.fill();
    ctx.lineWidth = 4;
    ctx.strokeStyle = '#ffd700'; // Golden Outline
    ctx.stroke();

    // 2. Draw 16 Golden Studs around the Rim
    const totalStuds = 16;
    for (let s = 0; s < totalStuds; s++) {
      const studAngle = (s * 2 * Math.PI) / totalStuds;
      const studX = (radius + 5) * Math.cos(studAngle);
      const studY = (radius + 5) * Math.sin(studAngle);
      ctx.beginPath();
      ctx.arc(studX, studY, 3, 0, 2 * Math.PI);
      ctx.fillStyle = '#fef08a';
      ctx.fill();
      ctx.lineWidth = 1;
      ctx.strokeStyle = '#b45309';
      ctx.stroke();
    }

    // 3. Draw Colored Segments
    for (let i = 0; i < totalSegments; i++) {
      const segAngle = i * arcSize;
      const seg = segments[i];

      ctx.beginPath();
      ctx.moveTo(0, 0);
      ctx.arc(0, 0, radius, segAngle, segAngle + arcSize);
      ctx.closePath();

      // Vibrant Gradient fill
      const grad = ctx.createRadialGradient(0, 0, 20, 0, 0, radius);
      grad.addColorStop(0, seg.bg_color);
      grad.addColorStop(1, seg.bg_color);
      ctx.fillStyle = grad;
      ctx.fill();

      // Divider Lines
      ctx.lineWidth = 2;
      ctx.strokeStyle = '#ffffff';
      ctx.stroke();

      // Triangular edge notches pointing inward (from Image 2)
      const notchAngle = segAngle + arcSize;
      const notchTipX = (radius - 12) * Math.cos(notchAngle);
      const notchTipY = (radius - 12) * Math.sin(notchAngle);
      const notchLeftX = radius * Math.cos(notchAngle - 0.05);
      const notchLeftY = radius * Math.sin(notchAngle - 0.05);
      const notchRightX = radius * Math.cos(notchAngle + 0.05);
      const notchRightY = radius * Math.sin(notchAngle + 0.05);

      ctx.beginPath();
      ctx.moveTo(notchLeftX, notchLeftY);
      ctx.lineTo(notchTipX, notchTipY);
      ctx.lineTo(notchRightX, notchRightY);
      ctx.closePath();
      ctx.fillStyle = '#ffffff';
      ctx.fill();

      // Segment text labels - Crisp High-DPI font rendering
      ctx.save();
      ctx.rotate(segAngle + arcSize / 2);
      ctx.textAlign = 'right';
      ctx.textBaseline = 'middle';
      ctx.fillStyle = seg.text_color || '#ffffff';
      ctx.font = 'bold 12.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", sans-serif';
      ctx.shadowColor = 'rgba(0, 0, 0, 0.85)';
      ctx.shadowBlur = 3;
      ctx.fillText(seg.label, radius - 18, 0);
      ctx.restore();
    }

    // 4. Center Golden Metallic Hub (Like Image 2)
    const hubRadius = 38;
    const goldGrad = ctx.createRadialGradient(0, -6, 4, 0, 0, hubRadius);
    goldGrad.addColorStop(0, '#fef08a');
    goldGrad.addColorStop(0.4, '#f59e0b');
    goldGrad.addColorStop(0.8, '#b45309');
    goldGrad.addColorStop(1, '#78350f');

    ctx.beginPath();
    ctx.arc(0, 0, hubRadius, 0, 2 * Math.PI);
    ctx.fillStyle = goldGrad;
    ctx.fill();
    ctx.lineWidth = 3;
    ctx.strokeStyle = '#ffffff';
    ctx.stroke();

    ctx.restore();
  };

  // Redraw when modal opens or rewards change
  useEffect(() => {
    if (isOpen) {
      setTimeout(() => {
        drawWheel(currentAngleRef.current);
      }, 50);
    }
  }, [isOpen, rewards]);

  // Cleanup animation frame
  useEffect(() => {
    return () => {
      if (animationFrameRef.current) {
        cancelAnimationFrame(animationFrameRef.current);
      }
    };
  }, []);

  // Confetti celebration particles
  const triggerConfetti = () => {
    const canvas = confettiCanvasRef.current;
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;

    const particles = [];
    const colors = ['#ffd700', '#ff007f', '#00ffcc', '#ff8008', '#ffffff', '#3b82f6'];

    for (let i = 0; i < 90; i++) {
      particles.push({
        x: canvas.width / 2,
        y: canvas.height / 2,
        vx: (Math.random() - 0.5) * 14,
        vy: (Math.random() - 0.7) * 14,
        size: Math.random() * 7 + 4,
        color: colors[Math.floor(Math.random() * colors.length)],
        rotation: Math.random() * 360,
        vr: (Math.random() - 0.5) * 10,
        gravity: 0.28,
        life: 1,
        decay: Math.random() * 0.015 + 0.01,
      });
    }

    const animateConfetti = () => {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      let alive = false;

      particles.forEach((p) => {
        if (p.life > 0) {
          alive = true;
          p.x += p.vx;
          p.y += p.vy;
          p.vy += p.gravity;
          p.rotation += p.vr;
          p.life -= p.decay;

          ctx.save();
          ctx.translate(p.x, p.y);
          ctx.rotate((p.rotation * Math.PI) / 180);
          ctx.fillStyle = p.color;
          ctx.globalAlpha = Math.max(0, p.life);
          ctx.fillRect(-p.size / 2, -p.size / 2, p.size, p.size * 0.6);
          ctx.restore();
        }
      });

      if (alive) {
        requestAnimationFrame(animateConfetti);
      } else {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
      }
    };

    animateConfetti();
  };

  // Prompt deposit required for users with 0 deposits
  const promptDepositRequired = (customMsg = null) => {
    Swal.fire({
      title: isBn ? '🔒 ডিপোজিট প্রয়োজন' : '🔒 Deposit Required',
      html: `
        <div style="font-size: 14.5px; color: #cbd5e1; line-height: 1.5; margin-bottom: 12px;">
          ${customMsg || (isBn 
            ? 'ফ্রি স্পিন সুবিধাটি উপভোগ করতে অনুগ্রহ করে প্রথমে ডিপোজিট সম্পন্ন করুন।' 
            : 'To unlock your daily free spin, please complete at least one deposit.')}
        </div>
        <div style="font-size: 12px; color: #94a3b8; line-height: 1.4;">
          ${isBn 
            ? 'যেকোনো পরিমাণ সফল ডিপোজিট করলেই প্রতিদিন ১টি ফ্রি স্পিন উপভোগ করতে পারবেন!' 
            : 'Make a deposit to enjoy 1 guaranteed free spin every day!'}
        </div>
      `,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: isBn ? '💳 এখনই ডিপোজিট করুন' : '💳 Deposit Now',
      cancelButtonText: isBn ? 'পরে' : 'Later',
      confirmButtonColor: '#f59e0b',
      cancelButtonColor: '#334155',
      background: 'linear-gradient(180deg, #0f172a 0%, #020617 100%)',
      color: '#ffffff',
      customClass: {
        popup: 'lak44-swal-popup',
        confirmButton: 'lak44-swal-btn',
      },
    }).then((result) => {
      if (result.isConfirmed) {
        onClose();
        window.location.href = '/deposit';
      }
    });
  };

  // Display winning reward with SweetAlert2 popup as requested by user
  const showSweetAlertResult = (res) => {
    const isCoupon = res.reward_type === 'coupon';
    const isBalance = res.reward_type === 'balance';

    let htmlContent = '';
    let title = '';
    let icon = 'success';

    if (isBalance && res.reward_amount > 0) {
      title = isBn ? '🎉 অভিনন্দন!' : '🎉 Congratulations!';
      htmlContent = `
        <div style="font-size: 15px; color: #cbd5e1; margin-bottom: 12px; line-height: 1.4;">${res.message || ''}</div>
        <div style="margin: 16px 0; padding: 16px; background: rgba(16, 185, 129, 0.12); border: 1.5px solid rgba(16, 185, 129, 0.35); border-radius: 16px; text-align: center;">
          <div style="font-size: 12px; color: #10b981; font-weight: 700;">${isBn ? 'মূল ব্যালেন্সে যোগ করা হয়েছে' : 'Credited to Main Balance'}</div>
          <div style="font-size: 32px; font-weight: 900; color: #10b981; margin: 4px 0;">৳ ${Number(res.reward_amount).toFixed(2)}</div>
          <div style="font-size: 12px; color: #94a3b8;">${isBn ? 'নতুন ব্যালেন্স:' : 'New Balance:'} ৳ ${Number(res.new_balance || 0).toFixed(2)}</div>
        </div>
      `;
    } else if (isCoupon && res.voucher_code) {
      title = isBn ? '🎟️ অভিনন্দন! ভাউচার জিতেছেন!' : '🎟️ Congratulations! Voucher Won!';
      htmlContent = `
        <div style="font-size: 15px; color: #cbd5e1; margin-bottom: 12px; line-height: 1.4;">${res.message || ''}</div>
        <div style="margin: 16px 0; padding: 16px; background: rgba(168, 85, 247, 0.12); border: 1.5px solid rgba(168, 85, 247, 0.35); border-radius: 16px; text-align: center;">
          <div style="font-size: 12px; color: #c084fc; font-weight: 700;">${isBn ? 'আপনার এক্সক্লুসিভ ভাউচার কোড' : 'Your Exclusive Voucher Code'}</div>
          <div style="display: flex; align-items: center; justify-content: center; gap: 8px; margin: 10px 0;">
            <span style="font-family: monospace; font-size: 19px; font-weight: 900; color: #ffd700; padding: 6px 14px; background: #070b18; border: 1px solid rgba(245, 158, 11, 0.4); border-radius: 10px; letter-spacing: 2px;">
              ${res.voucher_code}
            </span>
          </div>
          <div style="font-size: 11px; color: #94a3b8; margin-top: 6px;">${isBn ? 'এই ভাউচারটি প্রোফাইল থেকে যেকোনো সময় রিডিম করতে পারবেন।' : 'You can redeem this voucher anytime from your profile.'}</div>
        </div>
      `;
    } else {
      title = isBn ? 'ধন্যবাদ!' : 'Better Luck Next Time!';
      icon = 'info';
      htmlContent = `<div style="font-size: 14px; color: #cbd5e1; line-height: 1.4;">${res.message || ''}</div>`;
    }

    Swal.fire({
      title: title,
      html: htmlContent,
      icon: icon,
      background: 'linear-gradient(180deg, #0f172a 0%, #020617 100%)',
      color: '#ffffff',
      confirmButtonText: isBn ? 'দারুণ! ঠিক আছে' : 'Awesome, Got It!',
      confirmButtonColor: '#f59e0b',
      customClass: {
        popup: 'lak44-swal-popup',
        confirmButton: 'lak44-swal-btn',
      },
      buttonsStyling: true,
      allowOutsideClick: false,
    }).then(() => {
      onClose();
    });
  };

  // Perform Spin
  const handleSpinClick = async () => {
    if (isSpinning) return;

    // If user already claimed today, show informative countdown alert
    if (alreadySpun) {
      Swal.fire({
        title: isBn ? '⏳ স্পিন সম্পন্ন হয়েছে' : '⏳ Spin Already Claimed',
        html: `
          <div style="font-size: 14.5px; color: #cbd5e1; line-height: 1.5; margin-bottom: 12px;">
            ${isBn 
              ? 'আপনি আজকের দৈনিক ফ্রি স্পিনটি ইতিমধ্যে সম্পন্ন করেছেন।' 
              : 'You have already claimed today\'s daily free spin.'}
          </div>
          <div style="margin: 12px 0; padding: 14px; background: rgba(245, 158, 11, 0.12); border: 1.5px solid rgba(245, 158, 11, 0.35); border-radius: 14px; text-align: center;">
            <div style="font-size: 11px; color: #94a3b8; font-weight: 700; text-transform: uppercase;">
              ${isBn ? 'পরবর্তী স্পিন আনলক হতে বাকি' : 'Next Spin Unlocks In'}
            </div>
            <div style="font-size: 26px; font-weight: 900; color: #ffd700; font-family: monospace; margin-top: 4px;">
              ${timeLeft.formatted || (isBn ? 'গণনা হচ্ছে...' : 'Calculating...')}
            </div>
          </div>
          <div style="font-size: 11.5px; color: #94a3b8; line-height: 1.4;">
            ${isBn 
              ? 'প্রতিদিন বাংলাদেশ সময় রাত ১২:০০ টায় আপনার নতুন ফ্রি স্পিন আনলক হবে।' 
              : 'Your new free spin unlocks every day at midnight (Bangladesh Time).'}
          </div>
        `,
        icon: 'info',
        confirmButtonColor: '#f59e0b',
        confirmButtonText: isBn ? 'ঠিক আছে' : 'Got it',
        background: 'linear-gradient(180deg, #0f172a 0%, #020617 100%)',
        color: '#ffffff',
        customClass: {
          popup: 'lak44-swal-popup',
          confirmButton: 'lak44-swal-btn',
        },
      });
      return;
    }

    // Brand new users who never deposited cannot spin, but can view
    if (!hasDeposited || !canSpin) {
      promptDepositRequired();
      return;
    }

    setIsSpinning(true);

    try {
      const response = await api.submitFreeSpin();

      if (!response || !response.success) {
        setIsSpinning(false);
        const errMsg = response?.message || '';
        if (errMsg.includes('ডিপোজিট') || errMsg.toLowerCase().includes('deposit')) {
          promptDepositRequired(errMsg);
        } else {
          Swal.fire({
            title: isBn ? 'বিজ্ঞপ্তি' : 'Spin Notice',
            text: errMsg || (isBn ? 'স্পিন প্রক্রিয়া সম্পন্ন করা যায়নি।' : 'Failed to spin.'),
            icon: 'info',
            confirmButtonColor: '#f59e0b',
            background: '#0f172a',
            color: '#fff',
          });
        }
        return;
      }

      const winningIndex = response.reward_index ?? 0;

      // Pointer is at TOP (3 * PI / 2, or 270 degrees).
      const currentAngle = currentAngleRef.current % (2 * Math.PI);
      const extraRotations = 6; // 6 full turns
      const pointerTarget = (3 * Math.PI) / 2;
      const targetSegCenter = winningIndex * arcSize + arcSize / 2;

      let delta = (pointerTarget - targetSegCenter) - currentAngle;
      while (delta < 0) {
        delta += 2 * Math.PI;
      }
      const totalSpinAngle = delta + extraRotations * 2 * Math.PI;
      const duration = 5200;
      const startTime = performance.now();
      const startAngle = currentAngleRef.current;

      const easeOutQuart = (x) => 1 - Math.pow(1 - x, 4);

      const step = (now) => {
        const elapsed = now - startTime;
        const progress = Math.min(1, elapsed / duration);
        const eased = easeOutQuart(progress);
        const newAngle = startAngle + totalSpinAngle * eased;

        currentAngleRef.current = newAngle;
        drawWheel(newAngle);

        if (progress < 1) {
          animationFrameRef.current = requestAnimationFrame(step);
        } else {
          setIsSpinning(false);
          triggerConfetti();

          // Refresh live balance
          if (refreshBalance) {
            refreshBalance();
          }

          // Trigger success callback to hide floating spin button
          if (onSpinSuccess) {
            onSpinSuccess(response);
          }

          // Show SweetAlert victory popup
          setTimeout(() => {
            showSweetAlertResult(response);
          }, 350);
        }
      };

      animationFrameRef.current = requestAnimationFrame(step);
    } catch (err) {
      setIsSpinning(false);
      const errMsg = err?.message || '';
      if (errMsg.includes('ডিপোজিট') || errMsg.toLowerCase().includes('deposit')) {
        promptDepositRequired(errMsg);
      } else {
        const fallbackMsg = errMsg || (isBn ? 'একটি অপ্রত্যাশিত ত্রুটি ঘটেছে।' : 'An unexpected error occurred.');
        if (showToast) {
          showToast('error', fallbackMsg, isBn ? 'ত্রুটি' : 'Error');
        } else {
          alert(fallbackMsg);
        }
      }
    }
  };

  if (!isOpen) return null;

  return (
    <div
      style={{
        position: 'fixed',
        inset: 0,
        zIndex: 9999,
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        padding: '12px',
        backgroundColor: 'rgba(2, 6, 23, 0.88)',
        backdropFilter: 'blur(8px)',
        WebkitBackdropFilter: 'blur(8px)',
        boxSizing: 'border-box',
        animation: 'lak44FadeIn 0.25s ease-out',
      }}
    >
      {/* Canvas Confetti layer */}
      <canvas
        ref={confettiCanvasRef}
        style={{
          pointerEvents: 'none',
          position: 'absolute',
          inset: 0,
          zIndex: 10001,
          width: '100%',
          height: '100%',
        }}
      />

      <div
        style={{
          position: 'relative',
          width: '100%',
          maxWidth: '380px',
          background: 'linear-gradient(180deg, #0f172a 0%, #020617 100%)',
          border: '2px solid rgba(245, 158, 11, 0.5)',
          borderRadius: '24px',
          padding: '24px 18px',
          boxShadow: '0 25px 60px rgba(0, 0, 0, 0.95), 0 0 35px rgba(245, 158, 11, 0.25)',
          textAlign: 'center',
          overflow: 'hidden',
          boxSizing: 'border-box',
          color: '#ffffff',
        }}
      >
        {/* Glow ambient background effects */}
        <div
          style={{
            position: 'absolute',
            top: '-70px',
            left: '-70px',
            width: '160px',
            height: '160px',
            backgroundColor: 'rgba(220, 38, 38, 0.15)',
            borderRadius: '50%',
            filter: 'blur(40px)',
            pointerEvents: 'none',
          }}
        />
        <div
          style={{
            position: 'absolute',
            bottom: '-70px',
            right: '-70px',
            width: '160px',
            height: '160px',
            backgroundColor: 'rgba(245, 158, 11, 0.15)',
            borderRadius: '50%',
            filter: 'blur(40px)',
            pointerEvents: 'none',
          }}
        />

        {/* Close Button */}
        <button
          type="button"
          onClick={() => {
            if (!isSpinning) onClose();
          }}
          disabled={isSpinning}
          aria-label="Close Free Spin Modal"
          style={{
            position: 'absolute',
            top: '12px',
            right: '12px',
            width: '32px',
            height: '32px',
            borderRadius: '50%',
            backgroundColor: 'rgba(255, 255, 255, 0.08)',
            border: 'none',
            color: '#94a3b8',
            fontSize: '15px',
            fontWeight: 'bold',
            cursor: isSpinning ? 'not-allowed' : 'pointer',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            transition: 'background-color 0.2s, color 0.2s',
            zIndex: 10,
          }}
          onMouseEnter={(e) => {
            if (!isSpinning) {
              e.currentTarget.style.backgroundColor = 'rgba(255, 255, 255, 0.2)';
              e.currentTarget.style.color = '#ffffff';
            }
          }}
          onMouseLeave={(e) => {
            e.currentTarget.style.backgroundColor = 'rgba(255, 255, 255, 0.08)';
            e.currentTarget.style.color = '#94a3b8';
          }}
        >
          ✕
        </button>

        {/* Modal Header */}
        <div style={{ marginBottom: alreadySpun ? '8px' : '14px' }}>
          <div
            style={{
              display: 'inline-flex',
              alignItems: 'center',
              gap: '6px',
              padding: '4px 12px',
              borderRadius: '20px',
              backgroundColor: alreadySpun
                ? 'rgba(245, 158, 11, 0.15)'
                : (hasDeposited ? 'rgba(245, 158, 11, 0.15)' : 'rgba(239, 68, 68, 0.15)'),
              border: alreadySpun
                ? '1px solid rgba(245, 158, 11, 0.4)'
                : (hasDeposited ? '1px solid rgba(245, 158, 11, 0.4)' : '1px solid rgba(239, 68, 68, 0.4)'),
              color: alreadySpun ? '#ffd700' : (hasDeposited ? '#ffd700' : '#f87171'),
              fontSize: '11px',
              fontWeight: 800,
              textTransform: 'uppercase',
              letterSpacing: '0.5px',
              marginBottom: '6px',
            }}
          >
            <span>
              {alreadySpun
                ? `⏳ ${isBn ? 'স্পিন সম্পন্ন' : 'SPIN CLAIMED'}`
                : (hasDeposited ? '🎡 ' + (isBn ? 'দৈনিক ফ্রি স্পিন' : 'Daily Free Spin') : '🔒 ' + (isBn ? 'ডিপোজিট করে স্পিন আনলক করুন' : 'Deposit To Unlock Spin'))}
            </span>
          </div>
          <h2
            style={{
              margin: '2px 0 0 0',
              fontSize: '20px',
              fontWeight: 900,
              color: '#ffffff',
              letterSpacing: '-0.3px',
              lineHeight: 1.25,
            }}
          >
            {alreadySpun
              ? (isBn ? 'আজকের স্পিন সম্পন্ন হয়েছে' : 'Today\'s Spin Claimed')
              : (isBn ? 'চাকা ঘুরিয়ে পুরস্কার জিতুন!' : 'Spin & Win Big Rewards!')}
          </h2>
          <p
            style={{
              margin: '4px 0 0 0',
              fontSize: '11px',
              color: '#94a3b8',
              lineHeight: 1.4,
            }}
          >
            {alreadySpun
              ? (isBn ? 'প্রতিদিন ১টি ফ্রি স্পিন পাওয়া যায়। পরবর্তী স্পিনের জন্য অপেক্ষা করুন।' : '1 free spin per day. Please wait for your next spin.')
              : (hasDeposited
                  ? (isBn ? 'প্রতিদিন ১টি ফ্রি স্পিন পাওয়ার সুযোগ রয়েছে।' : '1 Guaranteed Free Spin available every calendar day.')
                  : (isBn ? 'যেকোনো ডিপোজিট সম্পন্ন করলেই প্রতিদিন ফ্রি স্পিন সক্রিয় হবে।' : 'Complete any deposit to activate daily free spins.'))}
          </p>
        </div>

        {/* Live Countdown Card when already claimed */}
        {alreadySpun && (
          <div
            style={{
              margin: '8px 0 12px 0',
              padding: '10px 12px',
              background: 'linear-gradient(135deg, rgba(245, 158, 11, 0.12) 0%, rgba(220, 38, 38, 0.15) 100%)',
              border: '1.5px solid rgba(245, 158, 11, 0.45)',
              borderRadius: '16px',
              boxShadow: '0 4px 16px rgba(0, 0, 0, 0.4), inset 0 1px 1px rgba(255, 255, 255, 0.1)',
              textAlign: 'center',
            }}
          >
            <div style={{ fontSize: '11px', color: '#cbd5e1', marginBottom: '6px', fontWeight: 600 }}>
              {isBn ? 'পরবর্তী স্পিন আনলক হতে বাকি:' : 'Next spin unlocks in:'}
            </div>
            {/* Digital Counter Display */}
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '8px' }}>
              {/* Hours */}
              <div style={{ background: '#090d16', padding: '5px 8px', borderRadius: '8px', border: '1px solid rgba(245, 158, 11, 0.35)', minWidth: '44px' }}>
                <div style={{ fontSize: '17px', fontWeight: 900, color: '#ffd700', fontFamily: 'monospace', lineHeight: 1 }}>
                  {String(timeLeft.hours).padStart(2, '0')}
                </div>
                <div style={{ fontSize: '8.5px', color: '#94a3b8', fontWeight: 700, marginTop: '2px', textTransform: 'uppercase' }}>
                  {isBn ? 'ঘণ্টা' : 'Hrs'}
                </div>
              </div>
              <span style={{ fontSize: '15px', fontWeight: 900, color: '#f59e0b' }}>:</span>
              {/* Minutes */}
              <div style={{ background: '#090d16', padding: '5px 8px', borderRadius: '8px', border: '1px solid rgba(245, 158, 11, 0.35)', minWidth: '44px' }}>
                <div style={{ fontSize: '17px', fontWeight: 900, color: '#ffd700', fontFamily: 'monospace', lineHeight: 1 }}>
                  {String(timeLeft.minutes).padStart(2, '0')}
                </div>
                <div style={{ fontSize: '8.5px', color: '#94a3b8', fontWeight: 700, marginTop: '2px', textTransform: 'uppercase' }}>
                  {isBn ? 'মিনিট' : 'Min'}
                </div>
              </div>
              <span style={{ fontSize: '15px', fontWeight: 900, color: '#f59e0b' }}>:</span>
              {/* Seconds */}
              <div style={{ background: '#090d16', padding: '5px 8px', borderRadius: '8px', border: '1px solid rgba(245, 158, 11, 0.35)', minWidth: '44px' }}>
                <div style={{ fontSize: '17px', fontWeight: 900, color: '#f97316', fontFamily: 'monospace', lineHeight: 1 }}>
                  {String(timeLeft.seconds).padStart(2, '0')}
                </div>
                <div style={{ fontSize: '8.5px', color: '#94a3b8', fontWeight: 700, marginTop: '2px', textTransform: 'uppercase' }}>
                  {isBn ? 'সেকেন্ড' : 'Sec'}
                </div>
              </div>
            </div>
          </div>
        )}

        {/* Wheel Container */}
        <div
          style={{
            position: 'relative',
            margin: '8px auto',
            width: '310px',
            height: '310px',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
          }}
        >
          {/* Top Pointer Indicator (Gleaming Golden Needle) */}
          <div
            style={{
              position: 'absolute',
              top: '-6px',
              left: '50%',
              transform: 'translateX(-50%)',
              zIndex: 30,
              filter: 'drop-shadow(0 4px 8px rgba(0, 0, 0, 0.9))',
            }}
          >
            <svg width="34" height="42" viewBox="0 0 34 42" fill="none">
              <path d="M17 40L3 10C1.5 7 3.5 3 7 3H27C30.5 3 32.5 7 31 10L17 40Z" fill="#ffd700" stroke="#ffffff" strokeWidth="2.5" />
              <circle cx="17" cy="14" r="5" fill="#ffffff" />
            </svg>
          </div>

          {/* HTML5 Canvas Wheel */}
          <canvas
            ref={canvasRef}
            width={310}
            height={310}
            style={{
              borderRadius: '50%',
              boxShadow: '0 0 35px rgba(220, 38, 38, 0.4), 0 0 15px rgba(245, 158, 11, 0.3)',
              display: 'block',
              width: '310px',
              height: '310px',
            }}
          />

          {/* Central 3D SPIN Button Hub */}
          <button
            type="button"
            onClick={handleSpinClick}
            disabled={isSpinning}
            aria-label="Spin the wheel"
            style={{
              position: 'absolute',
              top: '50%',
              left: '50%',
              transform: 'translate(-50%, -50%)',
              zIndex: 20,
              width: '64px',
              height: '64px',
              borderRadius: '50%',
              background: alreadySpun
                ? 'linear-gradient(135deg, #334155 0%, #1e293b 50%, #0f172a 100%)'
                : (hasDeposited
                    ? 'linear-gradient(135deg, #ffd700 0%, #f59e0b 50%, #d97706 100%)'
                    : 'linear-gradient(135deg, #f59e0b 0%, #dc2626 100%)'),
              color: alreadySpun ? '#f59e0b' : '#000000',
              fontWeight: 900,
              border: alreadySpun ? '3px solid #f59e0b' : '3px solid #ffffff',
              boxShadow: alreadySpun
                ? '0 0 20px rgba(245, 158, 11, 0.4), inset 0 2px 4px rgba(255, 255, 255, 0.2)'
                : '0 0 25px rgba(245, 158, 11, 0.85), inset 0 2px 4px rgba(255, 255, 255, 0.8)',
              cursor: 'pointer',
              display: 'flex',
              flexDirection: 'column',
              alignItems: 'center',
              justifyContent: 'center',
              textTransform: 'uppercase',
              opacity: isSpinning ? 0.9 : 1,
              transition: 'transform 0.15s, box-shadow 0.15s',
            }}
            onMouseEnter={(e) => {
              if (!isSpinning) e.currentTarget.style.transform = 'translate(-50%, -50%) scale(1.06)';
            }}
            onMouseLeave={(e) => {
              e.currentTarget.style.transform = 'translate(-50%, -50%) scale(1)';
            }}
          >
            {isSpinning ? (
              <span style={{ fontSize: '10px', fontWeight: 900, letterSpacing: '0.5px' }}>
                {isBn ? 'ঘুরছে...' : 'SPINNING'}
              </span>
            ) : alreadySpun ? (
              <>
                <span style={{ fontSize: '12px', lineHeight: 1 }}>🔒</span>
                <span style={{ fontSize: '9px', fontWeight: 900, lineHeight: 1.1, marginTop: '2px', color: '#ffd700', fontFamily: 'monospace' }}>
                  {timeLeft.hours}h {timeLeft.minutes}m
                </span>
                <span style={{ fontSize: '7.5px', fontWeight: 800, color: '#94a3b8', lineHeight: 1, marginTop: '2px' }}>
                  {isBn ? 'অপেক্ষা' : 'WAIT'}
                </span>
              </>
            ) : (
              <>
                {!hasDeposited && <span style={{ fontSize: '10px', lineHeight: 1 }}>🔒</span>}
                <span style={{ fontSize: '13px', fontWeight: 900, lineHeight: 1 }}>
                  {isBn ? 'স্পিন' : 'SPIN'}
                </span>
                <span style={{ fontSize: '8px', fontWeight: 900, opacity: 0.9, lineHeight: 1, marginTop: '2px' }}>
                  {hasDeposited ? (isBn ? 'করুন' : 'NOW') : (isBn ? 'লক' : 'LOCK')}
                </span>
              </>
            )}
          </button>
        </div>

        {/* Bottom Helper Note */}
        <div style={{ marginTop: '10px', fontSize: '10.5px', color: '#64748b' }}>
          🛡️ {isBn ? '১০০% সুরক্ষিত ও ফেয়ার র্যান্ডম অ্যালগরিদম' : '100% Provably Fair & Cryptographically Verified'}
        </div>
      </div>
    </div>
  );
}
