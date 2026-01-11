<?php if ($site_closed): ?>
<div style="position: fixed; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%; 
            background: rgba(0, 0, 0, 0.7); 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            z-index: 9999; 
            animation: fadeInOverlay 0.5s ease-out;">
    <div style="background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%); 
                padding: 40px; 
                border-radius: 20px; 
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                max-width: 500px;
                width: 90%;
                text-align: center;
                animation: scaleIn 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
                border: 2px solid #e9ecef;">
        <div style="width: 80px; 
                    height: 80px; 
                    background: linear-gradient(135deg, #ca0adbff 0%, #03a15fff 100%); 
                    border-radius: 50%; 
                    display: flex; 
                    align-items: center; 
                    justify-content: center;
                    margin: 0 auto 25px auto;
                    animation: pulseLock 2s infinite;">
            <span style="font-size: 36px; color: white;">🔒</span>
        </div>
        
        <h3 style="margin: 0 0 15px 0; 
                  color: #dc3545; 
                  font-size: 24px; 
                  font-weight: 700;
                  font-family: 'Iskoola Pota', Arial, sans-serif;">
            
        </h3>
        
        <div style="background: #fdfeffff;
                 padding: 20px;
                 border-radius: 12px;
                 
                 margin: 20px 0;">
            <p style="margin: 0; 
                     color: #495057; 
                     font-size: 27px; 
                     line-height: 1.6;
                     font-family: 'Iskoola Pota', Arial, sans-serif;
                     font-weight: 500;">
                <?php echo nl2br(htmlspecialchars($close_reason)); ?>
            </p>
        </div>
        
        <div style="margin-top: 25px; 
                   font-size: 15px; 
                   color: #6c757d; 
                   font-weight: 600;
                   font-family: 'Iskoola Pota', Arial, sans-serif;
                   display: flex;
                   align-items: center;
                   justify-content: center;
                   gap: 10px;">
            ⏳ WAITING FOR RE-OPENING
        </div>
        
        <div style="margin-top: 30px; 
                   padding: 12px 0;
                   background: #e9ecef;
                   border-radius: 8px;
                   font-size: 14px;
                   color: #495057;
                   font-family: 'Iskoola Pota', Arial, sans-serif;">
            🔔 CLOSED 
        </div>
    </div>
</div>

<style>
@keyframes fadeInOverlay {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

@keyframes scaleIn {
    from {
        opacity: 0;
        transform: scale(0.8) translateY(-20px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

@keyframes pulseLock {
    0%, 100% {
        transform: scale(1);
        box-shadow: 0 0 0 0 rgba(19, 2, 250, 0.7);
    }
    50% {
        transform: scale(1.05);
        box-shadow: 0 0 0 15px rgba(220, 53, 69, 0);
    }
}

@keyframes gentleBounce {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-5px);
    }
}

/* Add gentle bounce to the entire modal */
div[style*="background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%)"] {
    animation: scaleIn 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94), gentleBounce 3s ease-in-out infinite;
}
</style>
<?php endif; ?>