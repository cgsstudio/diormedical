<?php
if (!defined('ABSPATH')) exit;
wp_enqueue_script('dior-chat-ui', DIOR_PORTAL_URL . 'assets/js/dior-chat.js', [], filemtime(DIOR_PORTAL_PATH . 'assets/js/dior-chat.js'), true);
?>
<link rel="stylesheet" href="<?php echo esc_url(DIOR_PORTAL_URL . 'assets/css/dior-chat.css?ver=' . filemtime(DIOR_PORTAL_PATH . 'assets/css/dior-chat.css')); ?>">

<section class="dior-tab-panel" id="tab-chat" style="display:none;">
 <div class="dior-chat-page" data-role="patient" data-user-id="<?php echo esc_attr(get_current_user_id()); ?>" data-own-avatar="<?php echo esc_url(get_avatar_url(get_current_user_id(), ['size' => 96])); ?>" data-ajax="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('dior_portal_nonce')); ?>" data-video-nonce="<?php echo esc_attr(wp_create_nonce('dior_video_call_toggle')); ?>">
  <div class="dior-chat-heading"><div><h2>Messages</h2><p>Communicate privately with your care team.</p></div><button type="button" class="dior-chat-new" hidden><i class="fas fa-plus"></i><span>New Message</span></button></div>
  <div class="dior-chat-layout">
   <aside class="dior-chat-list"><div class="dior-chat-list-head"><h3>Conversations</h3><span class="dior-chat-count">0</span></div><div class="dior-chat-contact-list"><div class="dior-chat-loading-list">Loading conversations...</div></div><div class="dior-chat-empty-list" hidden><i class="far fa-comments"></i><strong>No conversations yet</strong><p>Your assigned doctor conversations will appear here.</p></div></aside>
   <div class="dior-chat-thread">
    <div class="dior-chat-thread-head"><span class="dior-chat-avatar"><i class="fas fa-user-doctor"></i></span><div><strong class="dior-chat-current-name">Select a conversation</strong><small class="dior-chat-current-meta">Your care team</small></div><span class="dior-chat-secure"><i></i> Secure</span></div>
    <div class="dior-chat-messages" aria-live="polite"><div class="dior-chat-welcome"><i class="far fa-comments"></i><strong>Your messages will appear here</strong><p>Select a conversation to view messages.</p></div></div>
    <form class="dior-chat-compose"><input type="hidden" name="conversation_id" value=""><input class="dior-chat-file-input" type="file" name="chat_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" hidden><button type="button" class="dior-chat-attach" disabled aria-label="Attach document"><i class="fas fa-paperclip"></i></button><textarea name="message" rows="1" maxlength="5000" placeholder="Write a message..." aria-label="Write a message" disabled></textarea><button type="submit" class="dior-chat-send" disabled><i class="fas fa-paper-plane"></i><span>Send</span></button></form>
    <div class="dior-chat-file-note">PDF, JPG, PNG, DOC, DOCX, XLS or XLSX · Maximum 10 MB</div><div class="dior-chat-feedback" role="status"></div>
   </div>
  </div>
  <div class="dior-chat-modal" hidden><div class="dior-chat-modal-backdrop"></div><div class="dior-chat-modal-card" role="dialog" aria-modal="true" aria-labelledby="dior-chat-modal-title"><button type="button" class="dior-chat-modal-close" aria-label="Close">×</button><h3 id="dior-chat-modal-title">Start a conversation</h3><p>Select one of your assigned doctors.</p><select class="dior-chat-doctor-select"><option value="">Select doctor</option></select><div class="dior-chat-modal-actions"><button type="button" class="dior-chat-modal-cancel">Cancel</button><button type="button" class="dior-chat-modal-start">Start Chat</button></div></div></div>
 </div>
</section>