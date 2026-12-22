@verbatim
// FactoMind Sales Intelligence AI Module (External FastAPI Integration via Laravel Proxy)
function buildDemoWeeklyHistory(weeksCount = 12) {
  const sampleSales = [42, 48, 51, 46, 55, 62, 58, 64, 70, 68, 74, 81];
  const now = new Date();
  const day = now.getDay();
  const diffToMonday = (day === 0 ? -6 : 1) - day;
  const lastMonday = new Date(now.getFullYear(), now.getMonth(), now.getDate() + diffToMonday - 7);
  const rows = [];
  for (let i = weeksCount - 1; i >= 0; i--) {
    const d = new Date(lastMonday.getFullYear(), lastMonday.getMonth(), lastMonday.getDate() - i * 7);
    const yyyy = d.getFullYear();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    rows.push({
      week_start: `${yyyy}-${mm}-${dd}`,
      sales: sampleSales[(weeksCount - 1 - i) % sampleSales.length],
    });
  }
  return rows;
}

function SalesAi({ notify }) {
  const { L } = useLang();
  const [statusData, setStatusData] = useState(null);
  const [statusLoading, setStatusLoading] = useState(true);
  const [products, setProducts] = useState([]);
  const [productsLoading, setProductsLoading] = useState(true);

  const [selectedItemId, setSelectedItemId] = useState('');
  const [mode, setMode] = useState('erp'); // 'erp' | 'manual'
  const [productId, setProductId] = useState('');
  const [storeId, setStoreId] = useState('BEAUTY_ITALY_MAIN');
  const [currentStock, setCurrentStock] = useState('');
  const [includeExplanation, setIncludeExplanation] = useState(true);
  const [erpHistory, setErpHistory] = useState([]);
  const [historyLoading, setHistoryLoading] = useState(false);
  const [manualText, setManualText] = useState(() =>
    buildDemoWeeklyHistory(12).map(r => `${r.week_start},${r.sales}`).join('\n')
  );

  const [predicting, setPredicting] = useState(false);
  const [forecast, setForecast] = useState(null);
  const [forecastSource, setForecastSource] = useState('');
  const [errorMsg, setErrorMsg] = useState('');

  const [batchLoading, setBatchLoading] = useState(false);
  const [batchResult, setBatchResult] = useState(null);

  const checkStatus = async (forceRefresh = false) => {
    setStatusLoading(true);
    try {
      const url = forceRefresh ? '/api/v1/ai/sales/status?refresh=1' : '/api/v1/ai/sales/status';
      const { ok, data } = await apiJson(url);
      if (ok && data) {
        setStatusData(data);
        if (data.default_store_id) setStoreId(prev => prev || data.default_store_id);
      }
    } catch (e) {
      setStatusData({ health: { online: false, status: 'error', message: 'Network error' } });
    } finally {
      setStatusLoading(false);
    }
  };

  const loadProducts = async () => {
    setProductsLoading(true);
    try {
      const { ok, data } = await apiJson('/api/v1/ai/sales/products');
      if (ok && data?.products) {
        setProducts(data.products);
        if (data.default_store_id) setStoreId(data.default_store_id);
      }
    } finally {
      setProductsLoading(false);
    }
  };

  useEffect(() => {
    checkStatus();
    loadProducts();
  }, []);

  const handleSelectProduct = async (itemId) => {
    setSelectedItemId(itemId);
    setErrorMsg('');
    setForecast(null);
    if (!itemId) {
      setProductId('');
      setCurrentStock('');
      setErpHistory([]);
      return;
    }
    const found = products.find(p => String(p.id) === String(itemId));
    if (found) {
      setProductId(found.code || `ITEM_${found.id}`);
      setCurrentStock(String(found.approved_stock ?? 0));
    }
    setHistoryLoading(true);
    try {
      const { ok, data } = await apiJson(`/api/v1/ai/sales/history/${itemId}`);
      if (ok && data) {
        setErpHistory(data.weekly_history || []);
        if (data.item?.approved_stock !== undefined) {
          setCurrentStock(String(data.item.approved_stock));
        }
      } else {
        setErpHistory([]);
      }
    } finally {
      setHistoryLoading(false);
    }
  };

  const parseManualHistory = (text) => {
    const lines = text.split(/\r?\n/).map(l => l.trim()).filter(Boolean);
    const parsed = [];
    for (const line of lines) {
      const parts = line.split(/[,\t; ]+/).map(p => p.trim()).filter(Boolean);
      if (parts.length < 2) continue;
      const week_start = parts[0];
      const sales = Number(parts[1]);
      if (!/^\d{4}-\d{2}-\d{2}$/.test(week_start) || Number.isNaN(sales) || sales < 0) continue;
      parsed.push({ week_start, sales: Math.round(sales) });
    }
    return parsed;
  };

  const handlePredict = async (e) => {
    e.preventDefault();
    setErrorMsg('');
    setForecast(null);
    setPredicting(true);

    try {
      const payload = {
        store_id: storeId || 'BEAUTY_ITALY_MAIN',
        include_explanation: includeExplanation,
      };
      if (currentStock !== '') payload.current_stock = Number(currentStock);

      if (mode === 'erp') {
        if (!selectedItemId) {
          setErrorMsg(L('يرجى اختيار منتج من قاعدة البيانات أولاً.', 'Please select an ERP product first.'));
          setPredicting(false);
          return;
        }
        payload.item_id = Number(selectedItemId);
      } else {
        const manualRows = parseManualHistory(manualText);
        if (manualRows.length === 0) {
          setErrorMsg(L('صيغة السجل الأسبوعي غير صحيحة. استخدم: YYYY-MM-DD,sales', 'Invalid weekly history format. Use: YYYY-MM-DD,sales'));
          setPredicting(false);
          return;
        }
        payload.product_id = productId || 'DEMO_PRODUCT_001';
        payload.weekly_history = manualRows;
        if (selectedItemId) payload.item_id = Number(selectedItemId);
      }

      const { ok, data, errorMsg: apiErr } = await apiJson('/api/v1/ai/sales/predict', {
        method: 'POST',
        body: JSON.stringify(payload),
      });

      if (!ok || !data?.forecast) {
        setErrorMsg(apiErr || data?.message || L('فشل الاتصال بموديل المبيعات.', 'Failed to run sales forecast.'));
        return;
      }

      setForecast(data.forecast);
      setForecastSource(data.source || mode);
      notify(L('تم تشغيل توقع المبيعات بنجاح', 'Sales forecast generated successfully'));
    } catch (err) {
      setErrorMsg(L('حدث خطأ غير متوقع أثناء تشغيل التوقع.', 'Unexpected error while running forecast.'));
    } finally {
      setPredicting(false);
    }
  };

  const handleBatchForecast = async () => {
    setBatchLoading(true);
    setErrorMsg('');
    setBatchResult(null);
    try {
      const { ok, data, errorMsg: apiErr } = await apiJson('/api/v1/ai/sales/predict/batch', {
        method: 'POST',
        body: JSON.stringify({ store_id: storeId || 'BEAUTY_ITALY_MAIN', include_explanation: false }),
      });
      if (!ok || !data?.batch) {
        setErrorMsg(apiErr || data?.message || L('تعذر تنفيذ التوقع الجماعي.', 'Batch forecast failed.'));
        return;
      }
      setBatchResult(data);
      notify(L('اكتمل التوقع الجماعي للمنتجات', 'Batch forecast completed'));
    } finally {
      setBatchLoading(false);
    }
  };

  const health = statusData?.health || {};
  const isOnline = Boolean(health.online);

  const priorityTone = (priority) => {
    const p = String(priority || '').toLowerCase();
    if (p === 'high' || p === 'critical') return 'danger';
    if (p === 'medium' || p === 'moderate') return 'warning';
    return 'approved';
  };

  const trPriority = (priority) => {
    const p = String(priority || '').toLowerCase();
    if (p === 'critical') return L('حرجة', 'Critical');
    if (p === 'high') return L('عالية', 'High');
    if (p === 'medium' || p === 'moderate') return L('متوسطة', 'Medium');
    if (p === 'low') return L('منخفضة', 'Low');
    return priority || L('منخفضة', 'Low');
  };

  const trDirection = (dir) => {
    const d = String(dir || '').toLowerCase();
    if (d.includes('increase')) return L('يزيد التوقع', 'Increases prediction');
    if (d.includes('decrease')) return L('يقلل التوقع', 'Decreases prediction');
    return dir;
  };

  const trRecTitle = (title) => {
    const map = {
      'Potential Excess Inventory': 'احتمالية فائض مخزون',
      'Potential Stock Shortage': 'احتمالية عجز مخزون',
      'Inventory Data Missing': 'بيانات المخزون غير متوفرة',
      'Negligible Forecasted Demand': 'طلب متوقع ضعيف جداً',
      'Normal Sales Pattern': 'نمط مبيعات طبيعي',
      'Sales Anomaly Detected': 'تم رصد تغيّر غير معتاد في المبيعات',
      'High Demand Expected': 'طلب مرتفع متوقع',
      'Low Demand Expected': 'طلب منخفض متوقع',
    };
    return L(map[title] || title, title);
  };

  const trRecAction = (action) => {
    if (!action) return '';
    const map = {
      'Inventory coverage is substantially above the configured planning limit. Review stock aging and production plans.':
        'تغطية المخزون أعلى بكثير من الحد التخطيطي المحدد. راجع صلاحية المخزون وخطط الإنتاج.',
      'Review available stock, incoming orders and replenishment requirements.':
        'راجع الرصيد المتاح، وأوامر التوريد القادمة، واحتياجات إعادة التخزين.',
      'Provide current_stock to unlock stock coverage and shortage assessments.':
        'أدخل الرصيد الحالي لتفعيل حساب تغطية المخزون وتنبيهات العجز.',
      'Demand is very low; avoid overproduction and review slow-moving stock.':
        'الطلب متوقع منخفض جداً؛ تجنّب زيادة الإنتاج وراجع المخزون بطيء الحركة.',
    };
    return L(map[action] || action, action);
  };

  const trHealthMessage = (h) => {
    if (h?.online) return L('خدمة FactoMind متصلة وجاهزة للعمل.', 'FactoMind Sales AI is online and ready.');
    if (h?.status === 'disabled') return L('الخدمة معطّلة من ملف الإعدادات.', 'FactoMind Sales AI is disabled via config.');
    if (h?.status === 'unconfigured') return L('رابط خدمة الذكاء الاصطناعي غير مضاف بعد.', 'FACTOMIND_API_URL is not configured yet.');
    if (h?.status === 'unreachable') return L('تعذر الوصول لخدمة الذكاء الاصطناعي (قد تكون قيد التشغيل أو نائمة).', 'Could not reach the AI microservice (offline or waking up).');
    return h?.message || L('تحقق من إعداد FACTOMIND_API_URL في backend/.env', 'Configure FACTOMIND_API_URL in backend/.env');
  };

  const trFeature = (name) => {
    const map = {
      Lag_1: 'مبيعات الأسبوع السابق',
      Lag_2: 'مبيعات قبل أسبوعين',
      Lag_3: 'مبيعات قبل 3 أسابيع',
      Lag_4: 'مبيعات قبل 4 أسابيع',
      Last_Positive_Sales: 'آخر مبيعات فعلية',
      Weeks_Since_Last_Sale: 'أسابيع منذ آخر بيع',
      Positive_Mean_4: 'متوسط المبيعات (4 أسابيع)',
      Positive_Mean_8: 'متوسط المبيعات (8 أسابيع)',
      Positive_Mean_52: 'متوسط المبيعات (52 أسبوع)',
      Rolling_Mean_4: 'المتوسط المتحرك (4 أسابيع)',
      Rolling_Median_4: 'الوسيط المتحرك (4 أسابيع)',
      Rolling_Min_4: 'أقل مبيعات (4 أسابيع)',
      Rolling_Max_4: 'أعلى مبيعات (4 أسابيع)',
    };
    return L(map[name] ? `${map[name]} (${name})` : name, name);
  };

  const renderExplainSection = (title, exp) => {
    if (!exp || !Array.isArray(exp.top_factors) || exp.top_factors.length === 0) return null;
    const maxAbs = Math.max(...exp.top_factors.map(f => Math.abs(Number(f.contribution || 0))), 0.0001);
    return (
      <div style={{ marginTop: 14 }}>
        <div style={{ fontSize: 12, fontWeight: 700, color: 'var(--noir-950)', marginBottom: 8 }}>{title}</div>
        <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
          {exp.top_factors.map((factor, idx) => {
            const val = Number(factor.contribution || 0);
            const pct = Math.min(100, Math.round((Math.abs(val) / maxAbs) * 100));
            const positive = val >= 0;
            return (
              <div key={idx} style={{ background: 'var(--stone-50)', border: '1px solid var(--stone-200)', borderRadius: 10, padding: '8px 12px' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8, fontSize: 12, flexWrap: 'wrap' }}>
                  <strong style={{ color: 'var(--noir-900)' }}>{trFeature(factor.feature)}</strong>
                  <span style={{ color: positive ? 'var(--emerald-dark)' : 'var(--rose-dark)', fontWeight: 700 }}>
                    {positive ? '+' : ''}{val.toFixed(3)} · {trDirection(factor.direction)}
                  </span>
                </div>
                <div style={{ display: 'flex', alignItems: 'center', gap: 10, marginTop: 6 }}>
                  <div style={{ flex: 1, height: 6, borderRadius: 99, background: 'var(--stone-200)', overflow: 'hidden' }}>
                    <div style={{ width: `${pct}%`, height: '100%', background: positive ? 'var(--emerald)' : 'var(--rose)' }}/>
                  </div>
                  <small style={{ color: 'var(--stone-500)', fontSize: 11 }}>{L('القيمة:', 'val:')} {factor.feature_value}</small>
                </div>
              </div>
            );
          })}
        </div>
      </div>
    );
  };

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">{L('الذكاء الاصطناعي · FACTOMIND SALES AI', 'AI INTELLIGENCE · FACTOMIND SALES AI')}</span>
          <h1>{L('توقعات المبيعات الذكية ودعم القرار', 'AI Sales Forecasting & Decision Support')}</h1>
          <p>{L('ربط مباشر عبر Laravel مع خدمة FastAPI المستضافة خارجياً للتنبؤ بالمبيعات الأسبوعية وتحليل المخزون وتفسير العوامل (SHAP).', 'Connected securely via Laravel proxy to the external FastAPI microservice for weekly sales forecasts, stock gap alerts, and SHAP explanations.')}</p>
        </div>
        <div className="head-actions" style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
          <Button variant="secondary" icon="clock" onClick={() => checkStatus(true)} disabled={statusLoading}>
            {statusLoading ? L('جاري الفحص...', 'Checking...') : L('فحص الاتصال', 'Check Health')}
          </Button>
          <Button variant="primary" icon="sparkles" onClick={handleBatchForecast} disabled={batchLoading}>
            {batchLoading ? L('جاري التوقع...', 'Running Batch...') : L('توقع جماعي للكل', 'Batch Forecast All')}
          </Button>
        </div>
      </div>

      {/* Service Health Card */}
      <div className="card card-pad" style={{ marginBottom: 18, padding: 16, display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: 12 }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 12 }}>
          <div style={{ width: 40, height: 40, borderRadius: 12, display: 'grid', placeItems: 'center', background: isOnline ? 'var(--emerald-light)' : 'var(--amber-light)', color: isOnline ? 'var(--emerald-dark)' : 'var(--amber-dark)' }}>
            <Icon name="sparkles" size={20}/>
          </div>
          <div>
            <div style={{ display: 'flex', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
              <strong style={{ fontSize: 14 }}>{L('حالة خدمة الذكاء الاصطناعي (FactoMind)', 'FactoMind Microservice Status')}</strong>
              <Status type={isOnline ? 'approved' : (health.configured ? 'warning' : 'danger')}>
                {isOnline ? L('متصل وجاهز', 'Online') : (health.status || 'Offline')}
              </Status>
            </div>
            <div style={{ fontSize: 12, color: 'var(--stone-500)', marginTop: 3 }}>
              {trHealthMessage(health)}
              {health.host && <span style={{ marginInlineStart: 8, fontFamily: 'monospace' }}>({health.host})</span>}
            </div>
          </div>
        </div>
        <div style={{ display: 'flex', gap: '8px 18px', fontSize: 12, flexWrap: 'wrap' }}>
          <div><span style={{ color: 'var(--stone-500)' }}>{L('الإصدار', 'Version')}: </span><strong>{health.model_version || '—'}</strong></div>
          <div><span style={{ color: 'var(--stone-500)' }}>{L('الميزات', 'Features')}: </span><strong>{health.feature_count || '—'}</strong></div>
          <div><span style={{ color: 'var(--stone-500)' }}>{L('زمن الرد', 'Latency')}: </span><strong>{health.latency_ms ? `${health.latency_ms} ms` : '—'}</strong></div>
        </div>
      </div>

      {errorMsg && (
        <div className="card card-pad" style={{ marginBottom: 16, padding: 14, borderColor: 'var(--rose)', background: 'var(--rose-light)', color: 'var(--rose-dark)', fontSize: 13, fontWeight: 600 }}>
          ⚠ {errorMsg}
        </div>
      )}

      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(min(100%, 320px), 1fr))', gap: 18, alignItems: 'start' }}>
        {/* Left: Input Form */}
        <form onSubmit={handlePredict} className="card card-pad" style={{ padding: 20, display: 'flex', flexDirection: 'column', gap: 14, minWidth: 0 }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
            <h3 style={{ margin: 0, fontSize: 15 }}>{L('إعدادات التنبؤ لمنتج واحد', 'Single Product Forecast')}</h3>
            <div style={{ display: 'flex', gap: 6 }}>
              <button type="button" className={`btn ${mode === 'erp' ? 'btn-primary' : 'btn-secondary'}`} style={{ padding: '5px 10px', fontSize: 11 }} onClick={() => setMode('erp')}>
                {L('بيانات ERP', 'ERP History')}
              </button>
              <button type="button" className={`btn ${mode === 'manual' ? 'btn-primary' : 'btn-secondary'}`} style={{ padding: '5px 10px', fontSize: 11 }} onClick={() => setMode('manual')}>
                {L('سجل يدوي / ديمو', 'Manual / Demo')}
              </button>
            </div>
          </div>

          <label style={{ display: 'flex', flexDirection: 'column', gap: 6, fontSize: 12, fontWeight: 600 }}>
            {L('المنتج من قاعدة البيانات (اختياري في الوضع اليدوي)', 'ERP Product (optional in manual mode)')}
            <select className="erp-input" value={selectedItemId} onChange={e => handleSelectProduct(e.target.value)} disabled={productsLoading}>
              <option value="">{L('— اختر منتجاً —', '— Select product —')}</option>
              {products.map(p => (
                <option key={p.id} value={p.id}>
                  {p.code} · {p.name} ({p.approved_stock} {p.unit} · {p.sales_orders_count} {L('أمر بيع', 'orders')})
                </option>
              ))}
            </select>
          </label>

          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(min(100%, 160px), 1fr))', gap: 10 }}>
            <label style={{ display: 'flex', flexDirection: 'column', gap: 6, fontSize: 12, fontWeight: 600, minWidth: 0 }}>
              {L('كود المنتج (product_id)', 'Product ID')}
              <input className="erp-input" value={productId} onChange={e => setProductId(e.target.value)} placeholder="FG-SERUM-01" disabled={mode === 'erp' && Boolean(selectedItemId)}/>
            </label>
            <label style={{ display: 'flex', flexDirection: 'column', gap: 6, fontSize: 12, fontWeight: 600, minWidth: 0 }}>
              {L('الفرع / المخزن (store_id)', 'Store / Plant ID')}
              <input className="erp-input" value={storeId} onChange={e => setStoreId(e.target.value)} placeholder="BEAUTY_ITALY_MAIN"/>
            </label>
          </div>

          <label style={{ display: 'flex', flexDirection: 'column', gap: 6, fontSize: 12, fontWeight: 600 }}>
            {L('الرصيد المعتمد الحالي (current_stock)', 'Approved On-Hand Stock')}
            <input className="erp-input" type="number" min="0" step="0.01" value={currentStock} onChange={e => setCurrentStock(e.target.value)} placeholder={L('يُملأ تلقائياً من المخزون', 'Auto-filled from lots')}/>
          </label>

          {mode === 'erp' ? (
            <div style={{ background: 'var(--stone-50)', border: '1px solid var(--stone-200)', borderRadius: 10, padding: 12, fontSize: 12 }}>
              <div style={{ fontWeight: 700, marginBottom: 4 }}>
                {L('السجل الأسبوعي المسحوب تلقائياً من أوامر البيع:', 'Weekly history built from ERP sales_orders:')}
              </div>
              {historyLoading ? (
                <div style={{ color: 'var(--stone-500)' }}>{L('جاري التحميل...', 'Loading...')}</div>
              ) : erpHistory.length > 0 ? (
                <div style={{ color: 'var(--emerald-dark)' }}>
                  ✓ {L(`تم العثور على ${erpHistory.length} أسبوع متصل`, `Found ${erpHistory.length} consecutive weeks`)} ({erpHistory[0].week_start} → {erpHistory[erpHistory.length - 1].week_start})
                </div>
              ) : (
                <div style={{ color: 'var(--stone-500)' }}>
                  {L('لا توجد مبيعات مسجلة لهذا المنتج بعد — تقدر تجرب بزر "سجل يدوي / ديمو".', 'No sales recorded for this item yet — switch to "Manual / Demo" to test.')}
                </div>
              )}
            </div>
          ) : (
            <label style={{ display: 'flex', flexDirection: 'column', gap: 6, fontSize: 12, fontWeight: 600 }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span>{L('السجل الأسبوعي (YYYY-MM-DD,sales)', 'Weekly History (YYYY-MM-DD,sales)')}</span>
                <button type="button" className="btn btn-secondary" style={{ padding: '3px 8px', fontSize: 11 }} onClick={() => setManualText(buildDemoWeeklyHistory(12).map(r => `${r.week_start},${r.sales}`).join('\n'))}>
                  {L('تعبئة مثال ديمو', 'Load Demo Data')}
                </button>
              </div>
              <textarea
                className="erp-input"
                rows={7}
                value={manualText}
                onChange={e => setManualText(e.target.value)}
                style={{ fontFamily: 'monospace', fontSize: 12, direction: 'ltr', textAlign: 'left', padding: 10, borderRadius: 10, resize: 'vertical' }}
              />
            </label>
          )}

          <label style={{ display: 'flex', alignItems: 'center', gap: 8, fontSize: 12, cursor: 'pointer' }}>
            <input type="checkbox" checked={includeExplanation} onChange={e => setIncludeExplanation(e.target.checked)}/>
            <span>{L('تضمين تفسير العوامل (Tree SHAP Explanations)', 'Include Tree SHAP Explanations')}</span>
          </label>

          <Button type="submit" variant="primary" icon="sparkles" disabled={predicting}>
            {predicting ? L('جاري تشغيل الموديل...', 'Running Forecast...') : L('تشغيل توقع المبيعات', 'Run Sales Forecast')}
          </Button>
        </form>

        {/* Right: Results Panel */}
        <div className="card card-pad" style={{ padding: 20, minHeight: 280, minWidth: 0 }}>
          {predicting ? (
            <Loader text={L('جاري استدعاء موديل FactoMind...', 'Calling FactoMind AI microservice...')}/>
          ) : !forecast ? (
            <div style={{ textAlign: 'center', padding: '56px 20px', color: 'var(--stone-500)' }}>
              <div style={{ marginBottom: 10, opacity: 0.6 }}><Icon name="sparkles" size={32}/></div>
              <strong style={{ display: 'block', fontSize: 14, color: 'var(--noir-800)', marginBottom: 6 }}>
                {L('نتائج التنبؤ ستظهر هنا', 'Forecast results will appear here')}
              </strong>
              <span style={{ fontSize: 12 }}>
                {L('اختر منتجاً أو اضغط "سجل يدوي / ديمو" ثم شغل التوقع.', 'Select a product or use Manual / Demo mode, then click Run Sales Forecast.')}
              </span>
            </div>
          ) : (
            <div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8, flexWrap: 'wrap', marginBottom: 14 }}>
                <div>
                  <strong style={{ fontSize: 15 }}>{forecast.product_id}</strong>
                  <div style={{ fontSize: 11, color: 'var(--stone-500)' }}>
                    {forecast.forecast_week_start} → {forecast.forecast_week_end} · {forecast.history_weeks} {L('أسبوع', 'weeks')} · {forecastSource}
                  </div>
                </div>
                <Status type={priorityTone(forecast.decision_support?.overall_priority)}>
                  {L('الأولوية:', 'Priority:')} {trPriority(forecast.decision_support?.overall_priority)}
                </Status>
              </div>

              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(min(100%, 120px), 1fr))', gap: 10, marginBottom: 16 }}>
                <div style={{ background: 'var(--stone-50)', border: '1px solid var(--stone-200)', borderRadius: 12, padding: 12 }}>
                  <small style={{ color: 'var(--stone-500)', fontSize: 11 }}>{L('المبيعات المتوقعة', 'Predicted Sales')}</small>
                  <div style={{ fontSize: 22, fontWeight: 800, color: 'var(--noir-950)', marginTop: 4 }}>
                    {Number(forecast.prediction?.predicted_sales ?? 0).toFixed(1)}
                  </div>
                </div>
                <div style={{ background: 'var(--stone-50)', border: '1px solid var(--stone-200)', borderRadius: 12, padding: 12 }}>
                  <small style={{ color: 'var(--stone-500)', fontSize: 11 }}>{L('احتمالية البيع', 'Occurrence Prob.')}</small>
                  <div style={{ fontSize: 22, fontWeight: 800, color: 'var(--emerald-dark)', marginTop: 4 }}>
                    {(Number(forecast.prediction?.sales_probability ?? 0) * 100).toFixed(1)}%
                  </div>
                </div>
                <div style={{ background: 'var(--stone-50)', border: '1px solid var(--stone-200)', borderRadius: 12, padding: 12 }}>
                  <small style={{ color: 'var(--stone-500)', fontSize: 11 }}>{L('تغطية المخزون', 'Stock Coverage')}</small>
                  <div style={{ fontSize: 22, fontWeight: 800, color: 'var(--noir-900)', marginTop: 4 }}>
                    {forecast.decision_support?.stock_coverage_weeks != null
                      ? `${Number(forecast.decision_support.stock_coverage_weeks).toFixed(2)} ${L('أسبوع', 'w')}`
                      : '—'}
                  </div>
                </div>
              </div>

              {forecast.decision_support?.potential_stock_gap > 0 && (
                <div style={{ background: 'var(--amber-light)', color: 'var(--amber-dark)', borderRadius: 10, padding: '10px 12px', fontSize: 12, fontWeight: 600, marginBottom: 14 }}>
                  ⚠ {L('عجز مخزون محتمل:', 'Potential Stock Gap:')} {Number(forecast.decision_support.potential_stock_gap).toFixed(2)} {L('وحدة للأسبوع القادم', 'units next week')}
                </div>
              )}

              {Array.isArray(forecast.decision_support?.recommendations) && forecast.decision_support.recommendations.length > 0 && (
                <div style={{ marginBottom: 14 }}>
                  <div style={{ fontSize: 12, fontWeight: 700, marginBottom: 8 }}>{L('التوصيات الذكية', 'Smart Recommendations')}</div>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {forecast.decision_support.recommendations.map((rec, idx) => (
                      <div key={idx} style={{ border: '1px solid var(--stone-200)', borderRadius: 10, padding: '10px 12px' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8 }}>
                          <strong style={{ fontSize: 13 }}>{trRecTitle(rec.title)}</strong>
                          <Status type={priorityTone(rec.priority)}>{trPriority(rec.priority)}</Status>
                        </div>
                        <p style={{ margin: '4px 0 0', fontSize: 12, color: 'var(--stone-600)' }}>{trRecAction(rec.action)}</p>
                      </div>
                    ))}
                  </div>
                </div>
              )}

              {renderExplainSection(L('أهم العوامل المؤثرة في كمية المبيعات (SHAP)', 'Top Factors Driving Sales Quantity (SHAP)'), forecast.explanations?.quantity)}
              {renderExplainSection(L('أهم العوامل المؤثرة في احتمالية البيع (SHAP)', 'Top Factors Driving Sales Occurrence (SHAP)'), forecast.explanations?.occurrence)}

              {Array.isArray(forecast.warnings) && forecast.warnings.length > 0 && (
                <div style={{ marginTop: 14, fontSize: 11, color: 'var(--stone-500)', borderTop: '1px solid var(--stone-200)', paddingTop: 10 }}>
                  {forecast.warnings.map((w, i) => <div key={i}>ℹ {w}</div>)}
                </div>
              )}
            </div>
          )}
        </div>
      </div>

      {/* Batch Forecast Results Table */}
      {batchResult?.batch && (
        <div className="card card-pad" style={{ marginTop: 18, padding: 20 }}>
          <h3 style={{ margin: '0 0 12px', fontSize: 15 }}>{L('نتائج التوقع الجماعي للمنتجات', 'Batch Forecast Summary')}</h3>
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>{L('المنتج', 'Product ID')}</th>
                  <th>{L('الحالة', 'Status')}</th>
                  <th>{L('المبيعات المتوقعة', 'Predicted Sales')}</th>
                  <th>{L('الاحتمالية', 'Probability')}</th>
                  <th>{L('تغطية المخزون', 'Coverage (Weeks)')}</th>
                  <th>{L('الأولوية', 'Priority')}</th>
                </tr>
              </thead>
              <tbody>
                {(batchResult.batch.results || []).map((row, idx) => (
                  <tr key={idx}>
                    <td><strong>{row.product_id}</strong></td>
                    <td><Status type={row.status === 'success' ? 'approved' : 'danger'}>{row.status}</Status></td>
                    <td>{row.result?.prediction?.predicted_sales != null ? Number(row.result.prediction.predicted_sales).toFixed(1) : '—'}</td>
                    <td>{row.result?.prediction?.sales_probability != null ? `${(Number(row.result.prediction.sales_probability) * 100).toFixed(1)}%` : '—'}</td>
                    <td>{row.result?.decision_support?.stock_coverage_weeks != null ? Number(row.result.decision_support.stock_coverage_weeks).toFixed(2) : '—'}</td>
                    <td>
                      {row.result?.decision_support?.overall_priority
                        ? <Status type={priorityTone(row.result.decision_support.overall_priority)}>{row.result.decision_support.overall_priority}</Status>
                        : (row.error || '—')}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </div>
  );
}
@endverbatim
