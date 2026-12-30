// Native input remains the source of truth. Enhanced image mode is opt-in.
export function mediaUpload() {
    const imageTypes = ['image/jpeg','image/png','image/webp'];
    let form, submitGuard, resetHandler;
    return {
        names:'', source:'', objectUrl:'', ratio:'', initial:'', error:'', cropping:false,
        checking:false, generation:0, ready:false, enhanced:false, dragging:false, editing:false,
        cropX:50, cropY:50,
        init() {
            this.initial = this.$el.dataset.previewUrl || '';
            this.source = this.initial;
            this.ratio = this.$el.dataset.previewRatio || '';
            this.enhanced = this.$el.hasAttribute('data-image-editor');
            this.ready = this.enhanced;
            if (!this.enhanced) return;
            form = this.$el.closest('form');
            submitGuard = event => {
                if (this.$refs.file.matches(':disabled')) return;
                if (this.checking || this.cropping || this.$refs.file.validity.customError) {
                    event.preventDefault();
                    this.$el.querySelector('.ui-image-choose')?.focus();
                }
            };
            resetHandler = () => this.$nextTick(() => this.clearFile());
            form?.addEventListener('submit',submitGuard,true);
            form?.addEventListener('reset',resetHandler);
        },
        get canCrop() { return Boolean(this.objectUrl && ['1:1','3:1'].includes(this.ratio)); },
        release() { if(this.objectUrl) URL.revokeObjectURL(this.objectUrl); this.objectUrl=''; },
        limit(key) { return Number(this.$el.dataset[key]) || 0; },
        clearFile() {
            this.generation++;
            this.release();
            this.$refs.file.value='';
            this.$refs.file.setCustomValidity('');
            this.names=''; this.error=''; this.source=this.initial;
            this.checking=false; this.editing=false; this.cropX=50; this.cropY=50;
            this.$refs.file.dispatchEvent(new CustomEvent('atorit:media-changed',{bubbles:true}));
        },
        reject(message) {
            this.error=message;
            this.$refs.file.setCustomValidity(message);
            this.release(); this.source=this.initial;
        },
        chooseFile() {
            const input=this.$refs.file;
            if(this.checking || this.cropping || input.matches(':disabled')) return;
            // A rejected file can be selected again, including the same filename.
            // Keep a valid selection when the picker is cancelled.
            if(input.validity.customError || input.getAttribute('aria-invalid')==='true') this.clearFile();
            input.click();
        },
        async dropFile(event) {
            this.dragging=false;
            if(this.checking || this.cropping || this.$refs.file.matches(':disabled')) return;
            const files=event.dataTransfer?.files;
            if(!files?.length) return;
            if(files.length!==1) { this.error='فقط یک تصویر انتخاب کنید.'; return; }
            try {
                const transfer=new DataTransfer();
                transfer.items.add(files[0]);
                this.$refs.file.files=transfer.files;
                this.$refs.file.dispatchEvent(new Event('change',{bubbles:true}));
            } catch { this.error='فایل را با دکمه انتخاب تصویر وارد کنید.'; }
        },
        async selectFile(input) {
            const generation=++this.generation;
            this.release(); this.error=''; this.checking=false;
            this.editing=false; this.cropX=50; this.cropY=50;
            this.names=Array.from(input.files,file=>file.name).join('، ');
            this.source=this.initial;
            const file=input.files[0];
            if(!this.enhanced) {
                if(['1:1','3:1'].includes(this.ratio) && file && imageTypes.includes(file.type)) {
                    this.objectUrl=URL.createObjectURL(file); this.source=this.objectUrl;
                }
                return;
            }
            input.setCustomValidity('');
            if(!file) return;
            if(!imageTypes.includes(file.type)) { this.reject('فرمت تصویر باید JPEG، PNG یا WebP باشد.'); return; }
            const max=this.limit('maxBytes');
            if(max && file.size>max) { this.reject('حجم تصویر نباید بیشتر از '+(max/1048576).toLocaleString('fa-IR')+' مگابایت باشد.'); return; }
            this.checking=true;
            input.setCustomValidity('در حال بررسی تصویر…');
            let bitmap;
            try {
                bitmap=await createImageBitmap(file);
                if(generation!==this.generation || !input.isConnected) return;
                const w=bitmap.width,h=bitmap.height;
                const minW=this.limit('minWidth'),minH=this.limit('minHeight'),maxW=this.limit('maxWidth'),maxH=this.limit('maxHeight');
                if((minW&&w<minW)||(minH&&h<minH)||(maxW&&w>maxW)||(maxH&&h>maxH)) {
                    this.reject('ابعاد تصویر خارج از محدوده مجاز است؛ راهنمای فیلد را بررسی کنید.'); return;
                }
                this.objectUrl=URL.createObjectURL(file); this.source=this.objectUrl;
                input.setCustomValidity('');
            } catch {
                if(generation===this.generation) this.reject('تصویر قابل خواندن نیست؛ فایل دیگری انتخاب کنید.');
            } finally {
                bitmap?.close();
                if(generation===this.generation) this.checking=false;
            }
        },
        async crop() {
            if(!this.canCrop || this.cropping || this.checking) return;
            const input=this.$refs.file, file=input.files[0], generation=this.generation;
            this.cropping=true; this.error='';
            if(this.enhanced) input.setCustomValidity('در حال برش تصویر…');
            let bitmap;
            try {
                bitmap=await createImageBitmap(file);
                const ratio=this.ratio==='3:1'?3:1;
                const width=Math.min(bitmap.width,bitmap.height*ratio),height=width/ratio;
                const maxWidth=ratio===3?1800:800;
                const canvas=document.createElement('canvas');
                canvas.width=Math.floor(Math.min(width,maxWidth));
                canvas.height=Math.floor(canvas.width/ratio);
                if((ratio===3 && (canvas.width<600||canvas.height<200)) ||
                    (this.enhanced && (canvas.width<this.limit('minWidth')||canvas.height<this.limit('minHeight')))) throw new Error('small crop');
                canvas.getContext('2d').drawImage(bitmap,(bitmap.width-width)*this.cropX/100,(bitmap.height-height)*this.cropY/100,width,height,0,0,canvas.width,canvas.height);
                const blob=await new Promise(resolve=>canvas.toBlob(resolve,file.type,.9));
                const max=this.limit('maxBytes')||(ratio===3?5:2)*1048576;
                if(!blob || blob.type!==file.type || blob.size>max) throw new Error('invalid crop');
                if(generation!==this.generation || input.files[0]!==file || !input.isConnected) return;
                const transfer=new DataTransfer();
                transfer.items.add(new File([blob],file.name,{type:blob.type}));
                input.files=transfer.files;
                input.dispatchEvent(new Event('change',{bubbles:true}));
            } catch {
                if(generation===this.generation) {
                    this.error='برش انجام نشد؛ فایل اصلی حفظ شده است.';
                    if(this.enhanced) input.setCustomValidity('');
                }
            } finally { bitmap?.close(); this.cropping=false; }
        },
        destroy() {
            this.generation++; this.release();
            form?.removeEventListener('submit',submitGuard,true);
            form?.removeEventListener('reset',resetHandler);
        },
    };
}
