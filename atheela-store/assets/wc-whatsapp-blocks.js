(function () {
  if (!window.wc || !window.wc.wcBlocksRegistry || !window.wc.wcSettings || !window.wp || !window.wp.element) {
    return;
  }
  var settings = window.wc.wcSettings.getSetting('atheela_whatsapp_data', {});
  var decode = window.wp.htmlEntities && window.wp.htmlEntities.decodeEntities
    ? window.wp.htmlEntities.decodeEntities
    : function (s) { return s || ''; };
  var el = window.wp.element.createElement;
  var title = decode(settings.title) || 'الطلب والدفع عبر واتساب';
  var desc = decode(settings.description) || 'سيتم تسجيل طلبكِ وتوجيهكِ مباشرة إلى واتساب المتجر لتأكيد الطلب وإتمام الدفع.';

  var Label = function () {
    return el(
      'span',
      { style: { display: 'inline-flex', alignItems: 'center', gap: '8px', fontWeight: 700 } },
      el('span', {
        'aria-hidden': 'true',
        style: {
          display: 'inline-block',
          width: '10px',
          height: '10px',
          borderRadius: '50%',
          backgroundColor: '#198754',
        },
      }),
      title
    );
  };

  var Content = function () {
    return el('div', { style: { fontSize: '0.94em', lineHeight: 1.6 } }, desc);
  };

  window.wc.wcBlocksRegistry.registerPaymentMethod({
    name: 'atheela_whatsapp',
    label: el(Label, null),
    content: el(Content, null),
    edit: el(Content, null),
    canMakePayment: function () { return true; },
    ariaLabel: title,
    supports: { features: settings.supports || ['products'] },
  });
})();
