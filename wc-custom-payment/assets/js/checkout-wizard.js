jQuery(function($){
  $('#wcpm-next-btn').on('click', function(){
    $('.wcpm-step-window.step-1').hide();
    $('.wcpm-step-window.step-2').fadeIn();
  });
  $('#wcpm-prev-btn').on('click', function(){
    $('.wcpm-step-window.step-2').hide();
    $('.wcpm-step-window.step-1').fadeIn();
  });
});
