jQuery(function($){
  var $list = $('#sfa-items');
  var editorCounter = $list.find('.sfa-item').length; // Start counting from existing items

  function template(){
    var uniqueId = 'sfa_editor_new_' + editorCounter;
    editorCounter++;
    
    return $(
      '<div class="sfa-item" style="border:1px solid #ddd; padding:12px; margin-bottom:10px; background:#fff;">\
         <p><label><strong>Question (H3)</strong><br/><input type="text" name="sfa_items[][q]" class="widefat" /></label></p>\
         <p><label><strong>Answer (Rich Text Editor)</strong><br/>\
           <div class="temp-editor-container" data-editor-id="' + uniqueId + '"></div>\
         </label></p>\
         <p><button type="button" class="button sfa-remove-item">Remove</button></p>\
       </div>'
    );
  }

  function initializeTinyMCE(editorId) {
    // Create the textarea first
    var $container = $('[data-editor-id="' + editorId + '"]');
    $container.html('<textarea id="' + editorId + '" name="sfa_items[][a]" rows="6" style="width:100%;"></textarea>');
    
    // Initialize TinyMCE if available
    if (typeof tinymce !== 'undefined') {
      tinymce.init({
        selector: '#' + editorId,
        height: 200,
        menubar: false,
        plugins: 'lists link textcolor colorpicker hr paste',
        toolbar1: 'bold italic underline strikethrough | bullist numlist | link unlink | undo redo',
        toolbar2: 'formatselect | forecolor backcolor | alignleft aligncenter alignright alignjustify | outdent indent | hr',
        branding: false,
        resize: true,
        convert_urls: false,
        relative_urls: false,
        paste_as_text: false,
        setup: function(editor) {
          editor.on('init', function() {
            console.log('TinyMCE editor initialized: ' + editorId);
          });
        }
      });
    }
  }

  $('#sfa-add-item').on('click', function(){
    var $newItem = template();
    $list.append($newItem);
    
    // Get the editor ID and initialize TinyMCE
    var editorId = $newItem.find('[data-editor-id]').data('editor-id');
    
    // Small delay to ensure DOM is ready
    setTimeout(function() {
      initializeTinyMCE(editorId);
    }, 100);
  });

  $list.on('click', '.sfa-remove-item', function(){
    var $item = $(this).closest('.sfa-item');
    var $editorContainer = $item.find('[data-editor-id]');
    
    // Clean up TinyMCE editor if it exists
    if ($editorContainer.length > 0) {
      var editorId = $editorContainer.data('editor-id');
      
      if (typeof tinymce !== 'undefined' && tinymce.get(editorId)) {
        tinymce.remove('#' + editorId);
        console.log('TinyMCE editor removed: ' + editorId);
      }
    }
    
    $item.remove();
  });

  // Ensure all TinyMCE content is saved before form submission
  $('form').on('submit', function() {
    if (typeof tinymce !== 'undefined') {
      tinymce.triggerSave();
    }
  });
});