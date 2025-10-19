/**
 * assets/js/teesney-product-meta.js
 * Small helper for the Teesney product metabox.
 */
jQuery(function($){
  'use strict';

  // Placeholder: if you later add UI for dynamically changing product categories,
  // we can use this to refresh the variant select via AJAX.
  // For now it simply logs when the metabox is loaded.
  $(document).ready(function(){
    if (typeof console !== 'undefined') console.log('Teesney product meta JS loaded.');
  });

  // Example stub: when admin toggles the "Enable Customizable Product" checkbox,
  // ensure the variant dropdown is enabled/disabled accordingly.
  $(document).on('change', '#teesney_product_meta input[name="teesney_is_customizable"]', function(){
    var checked = $(this).is(':checked');
    $('#teesney_variant_select').prop('disabled', !checked);
  });

});
