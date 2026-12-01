<?php
// Heading
$_['heading_title']          = 'Landing Pages';

// Text
$_['text_success']           = 'Landing page saved.';
$_['text_deleted']           = 'Landing page deleted.';
$_['text_add']               = 'New landing page';
$_['text_edit']              = 'Edit landing page';
$_['text_no_results']        = 'No landing pages yet. Click "New landing page", pick a design and a product.';
$_['text_confirm']           = 'Delete the selected landing pages? This cannot be undone.';
$_['text_view']              = 'Open on store';
$_['text_preview']           = 'Preview';
$_['text_choose']            = '-- choose a design --';
$_['text_designs']           = 'Designs';
$_['text_no_designs']        = 'No designs yet. Click "Import design" and upload an Elementor template (.json).';
$_['text_import']            = 'Import design';
$_['text_import_help']       = 'Upload an Elementor template exported as .json (Elementor › Templates › Saved Templates › Export) or a CartFlows flow export. The design keeps its layout, colours, fonts and texts; its pictures are replaced by the product\'s pictures, and its own checkout / cart / form block is replaced by the store\'s order form.';
$_['text_imported']          = 'Design "%s" imported. Pick it in "New landing page".';
$_['text_imported_layout']   = 'Layout "%s" made from the page\'s sections. Its texts are placeholders: write your own in "Texts & pictures".';
$_['text_template_deleted']  = 'Design deleted.';
$_['text_used_by']           = '%s page(s)';
$_['text_unused']            = 'not used';
$_['entry_design_name']      = 'Design name';
$_['entry_price']            = 'Landing page price';
$_['entry_coupon']           = 'Coupon box';
$_['help_price']             = 'Price for this page only (the product page and normal checkout keep their price). Empty = the product\'s price%s. Quantity discounts and specials are not used when this is set; option prices are still added.';
$_['help_coupon']            = 'Show a coupon box in the order form. Customers can use codes from Marketing › Coupons, with the same rules (dates, minimum total, uses, products, free delivery).';
$_['entry_file']             = 'Elementor .json file';

// Column
$_['column_page']            = 'Page';
$_['column_template']        = 'Design';
$_['column_product']         = 'Product';
$_['column_orders']          = 'Orders';
$_['column_modified']        = 'Updated';

// Entry
$_['entry_name']             = 'Page name';
$_['entry_template']         = 'Design';
$_['entry_product']          = 'Product';
$_['entry_keyword']          = 'Page address (SEO URL)';
$_['entry_meta_title']       = 'Browser tab title';
$_['entry_meta_description'] = 'Google / Facebook description';
$_['entry_status']           = 'Status';

// Help
$_['help_name']              = 'Only you see this, e.g. "Smart watch Facebook ad".';
$_['help_product']           = 'Type a product name and pick it. Its pictures, price, options and stock are used on the page and in the order form.';
$_['help_keyword']           = 'Only letters, numbers and dashes, e.g. smart-watch-offer. The page opens at yoursite.com/smart-watch-offer.';
$_['help_texts']             = 'Every text of the design. Change the words you need; leave a box as it is to keep the design\'s text. Text inside < > is formatting (colour, bold): change only the words around it. {store_phone} shows your store phone.';
$_['help_pictures']          = 'Pictures come from the product automatically. Pick one here only to show a different picture in that spot.';

// Error
$_['error_permission']       = 'You do not have permission to change landing pages.';
$_['error_warning']          = 'Please check the form.';
$_['error_name']             = 'Write a page name (1 to 128 characters).';
$_['error_template']         = 'Choose a design.';
$_['error_product']          = 'Choose a product.';
$_['error_keyword']          = 'This address is already used by another page or product.';
$_['error_keyword_format']   = 'Use only letters, numbers and dashes.';
$_['error_video']            = 'Paste a YouTube link (youtube.com/watch?v=... or youtu.be/...).';
$_['error_price']            = 'Enter a price above 0, or leave it empty to use the product\'s price.';
$_['error_upload']           = 'Choose a .json file.';
$_['entry_link']             = 'or paste a link (.json file, or any web page for its layout)';
$_['error_upload_size']      = 'That file is too big (10 MB at most).';
$_['error_upload_type']      = 'Upload a .json file exported from Elementor.';
$_['error_folder']           = 'The design could not be saved: the folder system/landing_templates is not writable on the server.';
$_['error_template_used']    = 'This design is used by %s landing page(s). Change or delete those pages first.';
