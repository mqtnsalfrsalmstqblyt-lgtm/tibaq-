(() => {
  'use strict';
  const registry = window.wc && window.wc.wcBlocksRegistry;
  const settingsApi = window.wc && window.wc.wcSettings;
  const element = window.wp && window.wp.element;
  const entities = window.wp && window.wp.htmlEntities;
  if (!registry || !settingsApi || !element) return;

  const data = settingsApi.getSetting('rawnaq_whatsapp_data', {});
  const decode = (str) => (entities && entities.decodeEntities ? entities.decodeEntities(str || '') : (str || ''));
  const label = decode(data.title || 'الطلب والدفع عبر واتساب');
  const desc = decode(data.description || 'سيتم تسجيل طلبكِ وتوجيهكِ مباشرة إلى واتساب لإتمام الدفع.');

  const Content = () => element.createElement('div', { dir: 'rtl', style: { lineHeight: 1.7 } }, desc);
  const Label = () => element.createElement('span', { style: { fontWeight: 700 } }, label);

  registry.registerPaymentMethod({
    name: 'rawnaq_whatsapp',
    label: element.createElement(Label, null),
    content: element.createElement(Content, null),
    edit: element.createElement(Content, null),
    canMakePayment: () => true,
    ariaLabel: label,
    supports: { features: data.supports || ['products'] },
  });
})();
