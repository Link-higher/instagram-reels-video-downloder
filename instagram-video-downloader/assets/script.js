jQuery(document).ready(function($) {
    
    // Paste button functionality
    $('#ivd-paste-btn').on('click', function(e) {
        e.preventDefault();
        navigator.clipboard.readText().then(function(text) {
            $('#ivd-url-input').val(text);
        }).catch(function(err) {
            console.error('Failed to read clipboard:', err);
        });
    });

    // Download button click
    $('#ivd-download-btn').on('click', function(e) {
        e.preventDefault();
        
        var $btn = $(this);
        var url = $('#ivd-url-input').val().trim();
        
        // Clear previous messages and results
        $('#ivd-message').hide();
        $('#ivd-result').hide();
        
        if (!url) {
            showMessage('Please enter an Instagram URL', 'error');
            return;
        }
        
        // Validate URL
        if (!url.includes('instagram.com')) {
            showMessage('Please enter a valid Instagram URL', 'error');
            return;
        }
        
        // Show loading state
        $btn.prop('disabled', true);
        $btn.find('.ivd-btn-text').hide();
        $btn.find('.ivd-btn-loader').show();
        
        // Make AJAX request
        $.ajax({
            url: ivdAjax.ajax_url,
            type: 'POST',
            data: {
                action: 'ivd_download_video',
                nonce: ivdAjax.nonce,
                url: url
            },
            success: function(response) {
                if (response.success) {
                    showMessage(response.data.message, 'success');
                    displayVideo(response.data.video_url, response.data.filename);
                } else {
                    showMessage(response.data.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showMessage('An error occurred. Please try again.', 'error');
                console.error('Error:', error);
            },
            complete: function() {
                // Reset button state
                $btn.prop('disabled', false);
                $btn.find('.ivd-btn-text').show();
                $btn.find('.ivd-btn-loader').hide();
            }
        });
    });
    
    // Show message function
    function showMessage(message, type) {
        var $message = $('#ivd-message');
        $message.removeClass('success error').addClass(type);
        $message.text(message);
        $message.fadeIn(300);
        
        // Auto hide success messages after 5 seconds
        if (type === 'success') {
            setTimeout(function() {
                $message.fadeOut(300);
            }, 5000);
        }
    }
    
    // Display video function
    function displayVideo(videoUrl, filename) {
        var $result = $('#ivd-result');
        var $video = $('#ivd-video');
        var $downloadLink = $('#ivd-download-link');
        
        $video.attr('src', videoUrl);
        $downloadLink.attr('href', videoUrl);
        $downloadLink.attr('download', filename || 'instagram_video.mp4');
        
        $result.fadeIn(300);
        
        // Scroll to result
        $('html, body').animate({
            scrollTop: $result.offset().top - 100
        }, 500);
    }
    
    // Enter key support
    $('#ivd-url-input').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            $('#ivd-download-btn').click();
        }
    });
    
    // Tab click animation (optional - just for UI effect)
    $('.ivd-tab').on('click', function() {
        $('.ivd-tab').removeClass('active');
        $(this).addClass('active');
    });
    
    // Tag click animation (optional - just for UI effect)
    $('.ivd-tag').on('click', function() {
        $(this).css('transform', 'scale(0.95)');
        setTimeout(() => {
            $(this).css('transform', '');
        }, 150);
    });
    
});