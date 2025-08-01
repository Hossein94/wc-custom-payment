jQuery(function($){
  // تابع ساخت selector ساده
  function getSelector(el) {
    var tag     = el.prop('tagName').toLowerCase();
    var id      = el.attr('id') ? '#'+el.attr('id') : '';
    var cls     = el.attr('class') ? '.' + el.attr('class').split(' ').join('.') : '';
    return tag + id + cls;
  }

  // هنگامی که هر المان کلیک می‌شود
  $(document.body).on('click', '*', function(e){
    var $el      = $(this);
    var tag      = $el.prop('tagName');
    var id       = $el.attr('id') || '';
    var classes  = $el.attr('class') || '';
    var text     = $el.text().trim().substring(0,50).replace(/\s+/g,' ');
    var selector = getSelector($el);

    // ارسال Ajax برای لاگ
    $.post(wcpm_ajax_obj.ajax_url, {
      action:    'wcpm_log_click',
      tag:       tag,
      id:        id,
      classes:   classes,
      text:      text,
      selector:  selector
    });
  });
});
