// 通用提示框组件
class Notification {
    // 显示提示框
    static show(message, type = 'info', duration = 3000) {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        
        const icon = {
            success: '✓',
            error: '✕',
            warning: '⚠',
            info: 'ℹ'
        }[type] || 'ℹ';
        
        notification.innerHTML = `
            <div class="notification-content">
                <span class="notification-icon">${icon}</span>
                <span class="notification-message">${message}</span>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // 触发动画
        setTimeout(() => notification.classList.add('show'), 10);
        
        // 自动关闭
        if (duration > 0) {
            setTimeout(() => this.close(notification), duration);
        }
        
        return notification;
    }
    
    // 关闭提示框
    static close(notification) {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }
    
    // 成功提示
    static success(message, duration = 3000) {
        return this.show(message, 'success', duration);
    }
    
    // 错误提示
    static error(message, duration = 4000) {
        return this.show(message, 'error', duration);
    }
    
    // 警告提示
    static warning(message, duration = 4000) {
        return this.show(message, 'warning', duration);
    }
    
    // 信息提示
    static info(message, duration = 3000) {
        return this.show(message, 'info', duration);
    }
}

// 确认对话框
class ConfirmDialog {
    static show(message, title = '確認', confirmText = '確定', cancelText = '取消') {
        return new Promise((resolve) => {
            const overlay = document.createElement('div');
            overlay.className = 'confirm-overlay';
            overlay.innerHTML = `
                <div class="confirm-dialog" onclick="event.stopPropagation()">
                    <div class="confirm-header">
                        <h3 class="confirm-title">${title}</h3>
                    </div>
                    <div class="confirm-body">
                        <p>${message}</p>
                    </div>
                    <div class="confirm-footer">
                        <button class="btn-cancel" onclick="this.closest('.confirm-overlay').remove(); window.__confirmResolve(false);">${cancelText}</button>
                        <button class="btn-confirm" onclick="this.closest('.confirm-overlay').remove(); window.__confirmResolve(true);">${confirmText}</button>
                    </div>
                </div>
            `;
            
            overlay.onclick = () => {
                overlay.remove();
                window.__confirmResolve(false);
            };
            
            document.body.appendChild(overlay);
            setTimeout(() => overlay.classList.add('show'), 10);
            
            window.__confirmResolve = resolve;
        });
    }
}

// 兼容原生 API 的包装函数
function showAlert(message, type = 'info') {
    Notification.show(message, type);
}

function showConfirm(message, title = '確認') {
    return ConfirmDialog.show(message, title);
}

// 全局样式（如果还没有加载）
if (!document.getElementById('notification-styles')) {
    const style = document.createElement('style');
    style.id = 'notification-styles';
    style.textContent = `
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #1e293b;
            color: #e5e7eb;
            padding: 16px 20px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
            z-index: 10000;
            min-width: 300px;
            max-width: 500px;
            opacity: 0;
            transform: translateX(400px);
            transition: all 0.3s ease;
            border-left: 4px solid #667eea;
        }
        
        .notification.show {
            opacity: 1;
            transform: translateX(0);
        }
        
        .notification-success {
            border-left-color: #48bb78;
        }
        
        .notification-error {
            border-left-color: #f56565;
        }
        
        .notification-warning {
            border-left-color: #ed8936;
        }
        
        .notification-info {
            border-left-color: #38bdf8;
        }
        
        .notification-content {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .notification-icon {
            font-size: 20px;
            font-weight: bold;
        }
        
        .notification-success .notification-icon {
            color: #48bb78;
        }
        
        .notification-error .notification-icon {
            color: #f56565;
        }
        
        .notification-warning .notification-icon {
            color: #ed8936;
        }
        
        .notification-info .notification-icon {
            color: #38bdf8;
        }
        
        .notification-message {
            flex: 1;
            white-space: pre-wrap;
            line-height: 1.5;
        }
        
        .confirm-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(4px);
            z-index: 10001;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .confirm-overlay.show {
            opacity: 1;
        }
        
        .confirm-dialog {
            background: #1e293b;
            border-radius: 16px;
            padding: 30px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            animation: slideUp 0.3s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .confirm-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #334155;
        }
        
        .confirm-title {
            color: #e5e7eb;
            font-size: 22px;
            font-weight: 600;
        }
        
        .confirm-body {
            margin-bottom: 20px;
        }
        
        .confirm-body p {
            color: #e5e7eb;
            font-size: 16px;
            line-height: 1.6;
            white-space: pre-wrap;
        }
        
        .confirm-footer {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        .btn-confirm {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-confirm:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
    `;
    document.head.appendChild(style);
}

