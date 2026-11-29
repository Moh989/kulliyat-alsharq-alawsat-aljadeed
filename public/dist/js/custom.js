(function($){

    "use strict";

    $(".inputtags").tagsinput('items');

    $(document).ready(function() {
        $('#example1').DataTable({
            autoWidth: false,
            language: {
            "lengthMenu":     "عرض _MENU_ مدخلات",
            "info":           "عرض _START_ الى _END_ من اصل _TOTAL_ مدخلات",
            "search":"بحث: ",
              'paginate': {
                'previous': '<span class="prev-icon">السابق</span>',
                'next': '<span class="next-icon">التالي</span>'
              }
            }
          });
    });

    $('.icp_demo').iconpicker();

    $(document).ready(function() {
        if ($.fn.summernote) {
            $('.snote').summernote();
            $('.snote_en').summernote();
        }
        $('.note-editor .note-btn.btn.dropdown-toggle').removeAttr('data-toggle').attr('data-bs-toggle','dropdown');
        
        // $('.dropdown-toggle').click(function() {
        //   alert( "Handler for .click() called." );
        // })
        
    });

    

    $('.datepicker').datepicker({ format: "yyyy/mm/dd" });
    $('.timepicker').timepicker({
        icons:
        {
            up: 'fa fa-angle-up',
            down: 'fa fa-angle-down'
        }
    });

})(jQuery);
