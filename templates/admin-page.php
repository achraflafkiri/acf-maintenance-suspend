<?php if (!defined('ABSPATH')) exit; ?>
<?php
$service = \ACF_MaintSuspend\Maintenance_Service::instance();
$enabled = $service->is_enabled();
$settings = $service->get_settings();
$retry_after = $service->get_retry_after();
$edit_url = $service->get_template_edit_url();
$presets = [0, 600, 1800, 3600, 7200, 21600, 43200, 86400];
$labels = [0 => 'Lifetime', 600 => '10 minutes', 1800 => '30 minutes', 3600 => '1 hour', 7200 => '2 hours', 21600 => '6 hours', 43200 => '12 hours', 86400 => '24 hours'];
$mode = in_array($retry_after, $presets, true) ? 'preset' : 'custom';
?>
<div class="wrap">
    <h1 style="font-family:Outfit,sans-serif;">Maintenance & Suspend</h1>
    <div style="max-width:980px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:20px;font-family:Outfit,sans-serif;">
        <p>Standalone plugin for maintenance / suspend mode. This is now separated from Master Toolset.</p>
        <p>
            <label><strong>Status:</strong></label>
            <label style="margin-left:10px;"><input type="checkbox" id="ms-enabled" <?php checked($enabled, true); ?>> Enable maintenance</label>
            <?php if ($edit_url): ?>
                <a href="<?php echo esc_url($edit_url); ?>" target="_blank" style="margin-left:12px;">Edit Elementor Template</a>
            <?php endif; ?>
        </p>
        <hr>
        <p><label>Render mode</label><br>
            <select id="ms-mode">
                <option value="dashboard" <?php selected(($settings['mode'] ?? 'dashboard') === 'dashboard', true); ?>>Dashboard Builder</option>
                <option value="elementor" <?php selected(($settings['mode'] ?? 'dashboard') === 'elementor', true); ?>>Elementor Template</option>
            </select>
        </p>
        <p><label>Title</label><br><input id="ms-title" type="text" value="<?php echo esc_attr($settings['title'] ?? ''); ?>" style="width:100%;max-width:500px;"></p>
        <p><label>Subtitle</label><br><input id="ms-subtitle" type="text" value="<?php echo esc_attr($settings['subtitle'] ?? ''); ?>" style="width:100%;max-width:500px;"></p>
        <p><label>Description</label><br><textarea id="ms-description" rows="3" style="width:100%;max-width:700px;"><?php echo esc_textarea($settings['description'] ?? ''); ?></textarea></p>
        <p><label>Contact line</label><br><input id="ms-contact-line" type="text" value="<?php echo esc_attr($settings['contact_line'] ?? ''); ?>" style="width:100%;max-width:700px;"></p>
        <p><label>Contact email</label><br><input id="ms-contact-email" type="email" value="<?php echo esc_attr($settings['contact_email'] ?? ''); ?>" style="width:100%;max-width:500px;"></p>
        <p><label>Logo URL</label><br><input id="ms-logo-url" type="url" value="<?php echo esc_attr($settings['logo_url'] ?? ''); ?>" style="width:100%;max-width:700px;"></p>
        <p>
            <label>Background</label> <input id="ms-bg" type="color" value="<?php echo esc_attr($settings['background_color'] ?? '#dcdcdc'); ?>">
            <label style="margin-left:10px;">Text</label> <input id="ms-text" type="color" value="<?php echo esc_attr($settings['text_color'] ?? '#1e2e46'); ?>">
            <label style="margin-left:10px;">Accent</label> <input id="ms-accent" type="color" value="<?php echo esc_attr($settings['accent_color'] ?? '#f2c230'); ?>">
        </p>
        <p><label>Retry-After</label><br>
            <select id="ms-retry-preset">
                <?php foreach ($presets as $preset): ?>
                    <option value="<?php echo esc_attr($preset); ?>" <?php selected($mode === 'preset' && $retry_after === $preset, true); ?>>
                        <?php echo esc_html($labels[$preset] ?? $preset); ?> (<?php echo esc_html($preset); ?> sec)
                    </option>
                <?php endforeach; ?>
                <option value="custom" <?php selected($mode === 'custom', true); ?>>Custom value</option>
            </select>
        </p>
        <p id="ms-retry-custom-wrap" style="<?php echo $mode === 'custom' ? '' : 'display:none;'; ?>">
            <input id="ms-retry-custom" type="number" min="60" step="60" value="<?php echo esc_attr($retry_after); ?>">
        </p>
        <p><button class="button button-primary" id="ms-save">Save settings</button></p>
    </div>
</div>
<script>
jQuery(function($){
  $('#ms-retry-preset').on('change', function(){ $('#ms-retry-custom-wrap').toggle($(this).val()==='custom'); });
  $('#ms-enabled').on('change', function(){
    $.post(acf_ms_data.ajax_url,{action:'acf_ms_toggle',nonce:acf_ms_data.nonce,enabled:$(this).is(':checked')},function(r){
      if(r.success){ Swal.fire('Updated', r.data.message, 'success'); } else { Swal.fire('Error', (r.data&&r.data.message)||'Error', 'error'); }
    });
  });
  $('#ms-save').on('click', function(){
    const preset = $('#ms-retry-preset').val();
    const retry = preset === 'custom' ? parseInt($('#ms-retry-custom').val(),10) : parseInt(preset,10);
    $.post(acf_ms_data.ajax_url,{
      action:'acf_ms_update', nonce:acf_ms_data.nonce, retry_after: retry, mode: $('#ms-mode').val(),
      title: $('#ms-title').val(), subtitle: $('#ms-subtitle').val(), description: $('#ms-description').val(),
      contact_line: $('#ms-contact-line').val(), contact_email: $('#ms-contact-email').val(), logo_url: $('#ms-logo-url').val(),
      background_color: $('#ms-bg').val(), text_color: $('#ms-text').val(), accent_color: $('#ms-accent').val()
    }, function(r){
      if(r.success){ Swal.fire('Saved', r.data.message, 'success'); }
      else { Swal.fire('Error', (r.data&&r.data.message)||'Error', 'error'); }
    });
  });
});
</script>

