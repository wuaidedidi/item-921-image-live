/**
 * UI组件库
 * 提供Toast、Modal、确认框等UI组件
 */

const Components = {
    
    // ======== Toast消息 ========
    
    toast: {
        container: null,
        
        init() {
            this.container = document.getElementById('toast-container');
        },
        
        /**
         * 显示Toast消息
         */
        show(message, type = 'info', duration = 3000) {
            if (!this.container) this.init();
            
            const icons = {
                success: '✅',
                error: '❌',
                warning: '⚠️',
                info: 'ℹ️'
            };
            
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = `
                <span class="toast-icon">${icons[type]}</span>
                <span class="toast-message">${message}</span>
                <button class="toast-close" onclick="this.parentElement.remove()">×</button>
            `;
            
            this.container.appendChild(toast);
            
            // 自动关闭
            setTimeout(() => {
                toast.style.animation = 'slideIn 0.3s ease reverse';
                setTimeout(() => toast.remove(), 300);
            }, duration);
        },
        
        success(message, duration) {
            this.show(message, 'success', duration);
        },
        
        error(message, duration) {
            this.show(message, 'error', duration);
        },
        
        warning(message, duration) {
            this.show(message, 'warning', duration);
        },
        
        info(message, duration) {
            this.show(message, 'info', duration);
        }
    },
    
    // ======== 模态框 ========
    
    modal: {
        container: null,
        
        init() {
            this.container = document.getElementById('modal-container');
        },
        
        /**
         * 显示模态框
         */
        show(options) {
            if (!this.container) this.init();
            
            const {
                title = '提示',
                content = '',
                footer = '',
                className = '',
                onClose = null
            } = options;
            
            const backdrop = document.createElement('div');
            backdrop.className = `modal-backdrop ${className}`;
            backdrop.innerHTML = `
                <div class="modal">
                    <div class="modal-header">
                        <h3 class="modal-title">${title}</h3>
                        <button class="modal-close" data-close>×</button>
                    </div>
                    <div class="modal-body">${content}</div>
                    ${footer ? `<div class="modal-footer">${footer}</div>` : ''}
                </div>
            `;
            
            // 关闭事件
            const closeModal = () => {
                backdrop.classList.remove('open');
                setTimeout(() => {
                    backdrop.remove();
                    if (onClose) onClose();
                }, 250);
            };
            
            backdrop.querySelector('[data-close]').onclick = closeModal;
            backdrop.onclick = (e) => {
                if (e.target === backdrop) closeModal();
            };
            
            this.container.appendChild(backdrop);
            
            // 触发动画
            requestAnimationFrame(() => {
                backdrop.classList.add('open');
            });
            
            return { backdrop, close: closeModal };
        },
        
        /**
         * 显示确认对话框
         */
        confirm(options) {
            return new Promise((resolve) => {
                const {
                    title = '确认操作',
                    message = '确定要执行此操作吗？',
                    icon = '⚠️',
                    iconType = 'warning',
                    confirmText = '确定',
                    cancelText = '取消',
                    confirmClass = 'btn-primary',
                    dangerous = false
                } = options;
                
                const modal = this.show({
                    title,
                    className: 'confirm-modal',
                    content: `
                        <div class="confirm-message">
                            <div class="confirm-icon ${dangerous ? 'danger' : iconType}">${icon}</div>
                            <p>${message}</p>
                        </div>
                    `,
                    footer: `
                        <button class="btn btn-outline" data-action="cancel">${cancelText}</button>
                        <button class="btn ${dangerous ? 'btn-danger' : confirmClass}" data-action="confirm">${confirmText}</button>
                    `
                });
                
                modal.backdrop.querySelector('[data-action="cancel"]').onclick = () => {
                    modal.close();
                    resolve(false);
                };
                
                modal.backdrop.querySelector('[data-action="confirm"]').onclick = () => {
                    modal.close();
                    resolve(true);
                };
            });
        },
        
        /**
         * 显示表单模态框
         */
        form(options) {
            const {
                title,
                fields = [],
                data = {},
                submitText = '提交',
                onSubmit
            } = options;
            
            const fieldsHtml = fields.map(field => {
                const value = data[field.name] || field.default || '';
                let inputHtml = '';
                
                switch (field.type) {
                    case 'select':
                        const optionsHtml = field.options.map(opt => 
                            `<option value="${opt.value}" ${value === opt.value ? 'selected' : ''}>${opt.label}</option>`
                        ).join('');
                        inputHtml = `<select name="${field.name}" class="form-select" ${field.required ? 'required' : ''}>${optionsHtml}</select>`;
                        break;
                    case 'textarea':
                        inputHtml = `<textarea name="${field.name}" class="form-textarea" placeholder="${field.placeholder || ''}" ${field.required ? 'required' : ''}>${value}</textarea>`;
                        break;
                    default:
                        inputHtml = `<input type="${field.type || 'text'}" name="${field.name}" class="form-input" value="${value}" placeholder="${field.placeholder || ''}" ${field.required ? 'required' : ''}>`;
                }
                
                return `
                    <div class="form-group">
                        <label>${field.label}${field.required ? ' *' : ''}</label>
                        ${inputHtml}
                    </div>
                `;
            }).join('');
            
            const modal = this.show({
                title,
                content: `<form id="modal-form">${fieldsHtml}</form>`,
                footer: `
                    <button type="button" class="btn btn-outline" data-action="cancel">取消</button>
                    <button type="submit" form="modal-form" class="btn btn-primary">${submitText}</button>
                `
            });
            
            // 绑定取消按钮事件
            const cancelBtn = modal.backdrop.querySelector('[data-action="cancel"]');
            if (cancelBtn) {
                cancelBtn.onclick = () => modal.close();
            }
            
            const form = modal.backdrop.querySelector('#modal-form');
            form.onsubmit = async (e) => {
                e.preventDefault();
                
                const formData = new FormData(form);
                const result = {};
                formData.forEach((value, key) => result[key] = value);
                
                const submitBtn = modal.backdrop.querySelector('[type="submit"]');
                submitBtn.disabled = true;
                submitBtn.textContent = '提交中...';
                
                try {
                    await onSubmit(result);
                    modal.close();
                } catch (error) {
                    Components.toast.error(error.message);
                    submitBtn.disabled = false;
                    submitBtn.textContent = submitText;
                }
            };
            
            return modal;
        },
        
        /**
         * 关闭所有模态框
         */
        closeAll() {
            if (!this.container) return;
            const modals = this.container.querySelectorAll('.modal-backdrop');
            modals.forEach(modal => {
                modal.classList.remove('open');
                setTimeout(() => modal.remove(), 250);
            });
        }
    },
    
    // ======== 图片预览 ========
    
    imagePreview: {
        show(src) {
            const modal = Components.modal.show({
                title: '图片预览',
                className: 'image-preview-modal',
                content: `<img src="${src}" alt="预览图片">`
            });
            
            // 点击图片也关闭
            modal.backdrop.querySelector('img').onclick = modal.close;
        }
    },
    
    // ======== 加载状态 ========
    
    loading: {
        overlay: null,
        
        show() {
            this.overlay = document.getElementById('loading-overlay');
            if (this.overlay) {
                this.overlay.classList.remove('hidden');
            }
        },
        
        hide() {
            this.overlay = document.getElementById('loading-overlay');
            if (this.overlay) {
                this.overlay.classList.add('hidden');
            }
        }
    },
    
    // ======== 分页 ========
    
    pagination: {
        render(container, options) {
            const { page, totalPages, onChange } = options;
            
            if (totalPages <= 1) {
                container.innerHTML = '';
                return;
            }
            
            let html = '';
            
            // 上一页
            html += `<button class="page-btn" ${page <= 1 ? 'disabled' : ''} data-page="${page - 1}">‹</button>`;
            
            // 页码
            const maxVisible = 5;
            let start = Math.max(1, page - Math.floor(maxVisible / 2));
            let end = Math.min(totalPages, start + maxVisible - 1);
            
            if (end - start < maxVisible - 1) {
                start = Math.max(1, end - maxVisible + 1);
            }
            
            if (start > 1) {
                html += `<button class="page-btn" data-page="1">1</button>`;
                if (start > 2) {
                    html += `<span class="page-btn" style="border:none;">...</span>`;
                }
            }
            
            for (let i = start; i <= end; i++) {
                html += `<button class="page-btn ${i === page ? 'active' : ''}" data-page="${i}">${i}</button>`;
            }
            
            if (end < totalPages) {
                if (end < totalPages - 1) {
                    html += `<span class="page-btn" style="border:none;">...</span>`;
                }
                html += `<button class="page-btn" data-page="${totalPages}">${totalPages}</button>`;
            }
            
            // 下一页
            html += `<button class="page-btn" ${page >= totalPages ? 'disabled' : ''} data-page="${page + 1}">›</button>`;
            
            container.innerHTML = html;
            
            // 绑定事件
            container.querySelectorAll('[data-page]').forEach(btn => {
                btn.onclick = () => {
                    const newPage = parseInt(btn.dataset.page);
                    if (newPage !== page && newPage >= 1 && newPage <= totalPages) {
                        onChange(newPage);
                    }
                };
            });
        }
    }
};

// 导出到全局
window.Components = Components;
