// Optional local image preview and explicit centered crop; native input remains the source of truth.
export function mediaUpload() {
    return {
        names: '', source: '', objectUrl: '', ratio: '', initial: '', error: '', cropping: false, generation: 0,
        init() {
            this.initial = this.$el.dataset.previewUrl || '';
            this.source = this.initial;
            this.ratio = this.$el.dataset.previewRatio || '';
        },
        get canCrop() { return Boolean(this.objectUrl && ['1:1','3:1'].includes(this.ratio)); },
        release() { if (this.objectUrl) URL.revokeObjectURL(this.objectUrl); this.objectUrl = ''; },
        selectFile(input) {
            this.generation++;
            this.release();
            this.error = '';
            this.names = Array.from(input.files, file => file.name).join('، ');
            this.source = this.initial;
            const file = input.files[0];
            if (['1:1','3:1'].includes(this.ratio) && file && ['image/jpeg','image/png','image/webp'].includes(file.type)) {
                this.objectUrl = URL.createObjectURL(file);
                this.source = this.objectUrl;
            }
        },
        async crop() {
            if (!this.canCrop || this.cropping) return;
            const input = this.$refs.file;
            const file = input.files[0];
            const generation = this.generation;
            this.cropping = true;
            this.error = '';
            let bitmap;
            try {
                bitmap = await createImageBitmap(file);
                const ratio = this.ratio === '3:1' ? 3 : 1;
                const width = Math.min(bitmap.width, bitmap.height * ratio);
                const height = width / ratio;
                const maxWidth = ratio === 3 ? 1800 : 800;
                const canvas = document.createElement('canvas');
                canvas.width = Math.floor(Math.min(width, maxWidth));
                canvas.height = Math.floor(canvas.width / ratio);
                if (ratio === 3 && (canvas.width < 600 || canvas.height < 200)) throw new Error('small crop');
                canvas.getContext('2d').drawImage(bitmap, (bitmap.width-width)/2, (bitmap.height-height)/2, width,height,0,0,canvas.width,canvas.height);
                const blob = await new Promise(resolve => canvas.toBlob(resolve, file.type, .9));
                if (!blob || blob.type !== file.type || blob.size > (ratio === 3 ? 5 : 2)*1024*1024) throw new Error('invalid crop');
                if (generation !== this.generation || input.files[0] !== file || !input.isConnected) return;
                const transfer = new DataTransfer();
                transfer.items.add(new File([blob], file.name, {type:blob.type}));
                input.files = transfer.files;
                input.dispatchEvent(new Event('change', {bubbles:true}));
            } catch {
                if (generation === this.generation) this.error = 'برش انجام نشد؛ فایل اصلی حفظ شده است.';
            } finally { bitmap?.close(); this.cropping = false; }
        },
        destroy() { this.generation++; this.release(); },
    };
}
