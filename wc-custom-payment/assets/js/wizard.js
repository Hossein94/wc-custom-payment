jQuery(function($){
    var $step1 = $('.wcpm-step-window.step-1'),
        $step2 = $('.wcpm-step-window.step-2');

    $('#wcpm-next-btn').on('click', function(e){
        e.preventDefault();
        $step1.hide();
        $step2.show();
        $(document.body).trigger('wcpm_step_changed', [2]);
    });

    $('#wcpm-prev-btn').on('click', function(e){
        e.preventDefault();
        $step2.hide();
        $step1.show();
        $(document.body).trigger('wcpm_step_changed', [1]);
    });
});
