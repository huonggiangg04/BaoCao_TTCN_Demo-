"use strict";
(() => {
  document.querySelectorAll('[data-gp-submit]').forEach((el) => {
    el.addEventListener('change', () => el.form.requestSubmit());
  });

  document.querySelectorAll('[data-gp-confirm]').forEach((el) => {
    el.addEventListener('click', (ev) => {
      if (!confirm(el.dataset.gpConfirm)) {
        ev.preventDefault();
      }
    });
  });

  document.querySelectorAll('[data-gp-view]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const key = btn.dataset.gpView;

      document.querySelectorAll('[data-gp-view]').forEach((b) => {
        b.setAttribute('aria-pressed', String(b === btn));
      });

      document.querySelectorAll('[data-gp-panel]').forEach((p) => {
        p.hidden = p.dataset.gpPanel !== key;
      });
    });
  });

  document.querySelectorAll('[data-gp-calendar]').forEach((root) => {
    const items = JSON.parse(root.querySelector('script[type="application/json"]').textContent);
    const label = root.querySelector('[data-month-label]');
    const grid = root.querySelector('[data-month-grid]');
    const detail = root.querySelector('[data-day-detail]');
    const [y, m] = root.dataset.today.split('-').map(Number);
    let month = new Date(y, m - 1, 1);

    const iso = (d) => {
      return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };

    const showDay = (day) => {
      detail.replaceChildren();

      const h = document.createElement('strong');
      h.textContent = day.split('-').reverse().join('/');
      detail.append(h);

      const matches = items.filter((t) => t.date === day);
      if (!matches.length) {
        const p = document.createElement('p');
        p.textContent = 'Không có mốc công việc.';
        detail.append(p);
      }

      matches.forEach((t) => {
        const a = document.createElement('a');
        a.href = t.link;
        a.className = 'gp-link-row';
        a.textContent = (t.done ? '✓ ' : '○ ') + t.title;
        detail.append(a);
      });
    };

    function render() {
      label.textContent = `Tháng ${month.getMonth() + 1}/${month.getFullYear()}`;
      grid.replaceChildren();

      ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'].forEach((s) => {
        const b = document.createElement('span');
        b.textContent = s;
        grid.append(b);
      });

      for (let i = 0; i < (month.getDay() + 6) % 7; i++) {
        grid.append(document.createElement('span'));
      }

      const end = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate();
      for (let d = 1; d <= end; d++) {
        const date = iso(new Date(month.getFullYear(), month.getMonth(), d));
        const b = document.createElement('button');
        const ts = items.filter((t) => t.date === date);

        b.type = 'button';
        b.textContent = d;
        if (ts.length) {
          b.classList.add(ts.every((t) => t.done) ? 'gp-day-done' : 'gp-day-task');
          b.textContent += ` · ${ts.length}`;
        }
        if (date === root.dataset.today) {
          b.classList.add('gp-today');
        }
        b.setAttribute('aria-label', `${date}, ${ts.length} mốc`);
        b.addEventListener('click', () => showDay(date));
        grid.append(b);
      }
    }

    root.querySelector('[data-month-prev]').addEventListener('click', () => {
      month.setMonth(month.getMonth() - 1);
      render();
    });
    root.querySelector('[data-month-next]').addEventListener('click', () => {
      month.setMonth(month.getMonth() + 1);
      render();
    });

    render();
    showDay(root.dataset.today);
  });

  document.querySelectorAll('[data-gp-weather]').forEach((root) => {
    const button = root.querySelector('[data-weather-load]');
    const output = root.querySelector('[data-weather-output]');

    button.addEventListener('click', async () => {
      button.disabled = true;
      output.textContent = 'Đang tải dự báo…';

      try {
        const params = new URLSearchParams({
          latitude: root.dataset.lat,
          longitude: root.dataset.lon,
          current: 'temperature_2m,relative_humidity_2m,wind_speed_10m',
          daily: 'precipitation_probability_max',
          timezone: 'Asia/Ho_Chi_Minh',
          forecast_days: '1',
        });
        const res = await fetch(
          'https://api.open-meteo.com/v1/forecast?' + params,
          { signal: AbortSignal.timeout(10000) },
        );
        if (!res.ok) {
          throw Error();
        }

        const data = await res.json();
        const c = data.current;
        const p = data.daily?.precipitation_probability_max?.[0];
        if (
          !c ||
          ![
            c.temperature_2m,
            c.relative_humidity_2m,
            c.wind_speed_10m,
          ].every(Number.isFinite)
        ) {
          throw Error();
        }

        let text = `${c.temperature_2m}°C · Độ ẩm ${c.relative_humidity_2m}% · Gió ${c.wind_speed_10m} km/h. `;
        if (Number.isFinite(p)) {
          text += `Khả năng mưa cao nhất hôm nay ${p}%. `;
        }
        text += `Cập nhật: ${c.time.replace('T', ' ')}. `;

        if (c.relative_humidity_2m >= 80) {
          text += 'Độ ẩm cao: quan sát lá, giữ thông thoáng. ';
        }
        if (p >= 60 && root.dataset.method === 'field') {
          text += 'Có khả năng mưa: kiểm tra đất trước khi tưới. ';
        }
        if (root.dataset.method === 'pot') {
          text += 'Kiểm tra thoát nước trong chậu. ';
        }
        if (root.dataset.method === 'greenhouse') {
          text += 'Kiểm tra nhiệt độ và thông gió trong nhà màng. ';
        }
        output.textContent = text + 'Nguồn: Open-Meteo.';
      } catch {
        output.textContent = 'Không tải được thời tiết. Kiểm tra kết nối Internet và thử lại.';
      } finally {
        button.disabled = false;
      }
    });
  });

  document.querySelectorAll('[data-gp-adjust]').forEach((form) => {
    const stage = form.querySelector('[name=stage]');
    const date = form.querySelector('[name=observed_date]');
    const preview = form.querySelector('[data-shift-preview]');
    const starts = JSON.parse(form.dataset.starts);
    const day = (x) => Date.parse(x + 'T00:00:00Z') / 86400000;

    function update() {
      const delta = day(date.value) - day(form.dataset.sow) - starts[stage.value];
      preview.textContent = Number.isFinite(delta)
        ? `Dự kiến dịch ${delta > 0 ? '+' : ''}${delta} ngày cho mốc chưa hoàn thành từ giai đoạn đã chọn; giữ nguyên mốc gốc.`
        : 'Chọn ngày quan sát.';
    }

    stage.addEventListener('change', update);
    date.addEventListener('change', update);
    update();
  });
})();
