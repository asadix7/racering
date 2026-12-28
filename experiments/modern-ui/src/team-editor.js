export function teamEditor() {
    return {
        mode:'self', username:'', base:'',
        init() {
            this.mode=this.$el.dataset.memberMode==='other'?'other':'self';
            this.username=this.$el.elements.namedItem('username')?.value || '';
            this.base=this.$el.dataset.publicBase || '/teams';
        },
        get publicAddress() { return this.base+'/'+(this.username.trim() || '…'); },
    };
}
