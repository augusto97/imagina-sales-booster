const filled = (v) => v !== '' && v !== null && v !== undefined && !Number.isNaN(Number(v));

/**
 * What a module still needs from the store before shoppers see it (the same
 * conditions its PHP class checks), or '' when it has everything.
 */
export function moduleNeeds(id, settings) {
  const s = settings || {};
  switch (id) {
    case 'return_policy':
      return filled(s.days) || (s.category_rules || []).some((r) => filled(r.days)) ? '' : 'Write how many days you give to return a product.';
    case 'delivery_estimator':
      return filled(s.shipping_days) ? '' : 'Write how many days the delivery takes.';
    case 'guarantee_box':
    case 'usp_bar':
      return s.texts_ok ? '' : 'Check the texts and switch on "These Texts Are True for My Store".';
    case 'quantity_discounts':
      return (s.tiers || []).length ? '' : 'Add your discount levels.';
    default:
      return '';
  }
}
