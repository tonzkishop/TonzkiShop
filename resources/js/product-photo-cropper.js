export default (price, cost) => ({
    price,
    cost,
    previews: [],
    queue: [],
    current: null,
    image: null,
    zoom: 1,
    horizontal: 50,
    vertical: 50,
    dragging: null,
    busy: false,
    error: '',

    get margin() {
        return this.price > 0 ? (this.price - this.cost) / this.price * 100 : 0;
    },

    pick(event) {
        const files = [...event.target.files];
        event.target.value = '';
        this.error = '';
        if (files.length + this.previews.length > 6) {
            this.error = 'Choose up to 6 new photos. Remove a selected photo to make room.';
            return;
        }
        if (files.some(file => !['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 4 * 1024 * 1024)) {
            this.error = 'Choose PNG, JPG or WebP photos up to 4 MB each.';
            return;
        }
        this.queue = files;
        this.next();
    },

    next() {
        if (!this.queue.length) {
            this.current = null;
            this.$refs.cropDialog.close();
            return;
        }
        this.openCrop({ source: this.queue.shift() });
    },

    openCrop(photo) {
        this.current = photo;
        this.image = null;
        this.zoom = 1;
        this.horizontal = 50;
        this.vertical = 50;
        this.error = '';
        if (!this.$refs.cropDialog.open) this.$refs.cropDialog.showModal();
        const sourceUrl = URL.createObjectURL(photo.source);
        const image = new Image();
        image.onload = () => {
            URL.revokeObjectURL(sourceUrl);
            if (this.current?.source !== photo.source) return;
            this.image = image;
            this.draw();
        };
        image.onerror = () => {
            URL.revokeObjectURL(sourceUrl);
            if (this.current?.source === photo.source) this.error = 'This photo could not be opened. Skip it and choose another image.';
        };
        image.src = sourceUrl;
    },

    cropRegion() {
        const size = Math.min(this.image.naturalWidth, this.image.naturalHeight) / this.zoom;
        return {
            size,
            x: (this.image.naturalWidth - size) * this.horizontal / 100,
            y: (this.image.naturalHeight - size) * this.vertical / 100,
        };
    },

    draw() {
        if (!this.image) return;
        const canvas = this.$refs.cropCanvas;
        const context = canvas.getContext('2d');
        const { size, x, y } = this.cropRegion();
        const frameSize = canvas.width * 0.75;
        const inset = (canvas.width - frameSize) / 2;
        const scale = frameSize / size;

        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(this.image, inset - x * scale, inset - y * scale,
            this.image.naturalWidth * scale, this.image.naturalHeight * scale);

        context.fillStyle = 'rgba(0, 0, 0, 0.6)';
        context.fillRect(0, 0, canvas.width, inset);
        context.fillRect(0, inset + frameSize, canvas.width, inset);
        context.fillRect(0, inset, inset, frameSize);
        context.fillRect(inset + frameSize, inset, inset, frameSize);

        context.strokeStyle = '#ffffff';
        context.lineWidth = 3;
        context.strokeRect(inset, inset, frameSize, frameSize);
        context.strokeStyle = 'rgba(255, 255, 255, 0.5)';
        context.lineWidth = 1;
        context.beginPath();
        for (let division = 1; division < 3; division++) {
            const position = inset + frameSize * division / 3;
            context.moveTo(position, inset);
            context.lineTo(position, inset + frameSize);
            context.moveTo(inset, position);
            context.lineTo(inset + frameSize, position);
        }
        context.stroke();
    },

    zoomByScroll(event) {
        if (!this.image || this.busy) return;
        const { size, x, y } = this.cropRegion();
        const unit = event.deltaMode === 1 ? 16 : event.deltaMode === 2 ? 512 : 1;
        const delta = Math.max(-100, Math.min(100, event.deltaY * unit));
        this.zoom = Math.max(1, Math.min(4, this.zoom * Math.exp(-delta * 0.002)));
        const nextSize = this.cropRegion().size;
        const position = (center, dimension) => dimension > nextSize
            ? Math.max(0, Math.min(100, (center - nextSize / 2) / (dimension - nextSize) * 100)) : 50;
        this.horizontal = position(x + size / 2, this.image.naturalWidth);
        this.vertical = position(y + size / 2, this.image.naturalHeight);
        this.draw();
    },

    startDrag(event) {
        if (!this.image || this.busy) return;
        event.target.setPointerCapture(event.pointerId);
        this.dragging = { x: event.clientX, y: event.clientY };
    },

    drag(event) {
        if (!this.dragging) return;
        const { size } = this.cropRegion();
        const ratio = size / (event.target.getBoundingClientRect().width * 0.75);
        const move = (value, delta, available) => available > 0
            ? Math.max(0, Math.min(100, value - delta * ratio / available * 100)) : 50;
        this.horizontal = move(this.horizontal, event.clientX - this.dragging.x, this.image.naturalWidth - size);
        this.vertical = move(this.vertical, event.clientY - this.dragging.y, this.image.naturalHeight - size);
        this.dragging = { x: event.clientX, y: event.clientY };
        this.draw();
    },

    async applyCrop() {
        if (!this.image || this.busy) return;
        this.busy = true;
        this.error = '';
        try {
            const canvas = document.createElement('canvas');
            canvas.width = canvas.height = 1024;
            const context = canvas.getContext('2d');
            const { size, x, y } = this.cropRegion();
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, 1024, 1024);
            context.drawImage(this.image, x, y, size, size, 0, 0, 1024, 1024);
            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.9));
            if (!blob) throw new Error('Unable to crop image');
            const file = new File([blob], `${this.current.source.name.replace(/\.[^.]+$/, '')}-square.jpg`, { type: 'image/jpeg' });
            const photo = { source: this.current.source, file, name: file.name, url: URL.createObjectURL(file) };
            const index = this.previews.indexOf(this.current);
            if (index >= 0) {
                URL.revokeObjectURL(this.previews[index].url);
                this.previews.splice(index, 1, photo);
            } else {
                this.previews.push(photo);
            }
            this.syncFiles();
            this.next();
        } catch {
            this.error = 'The photo could not be cropped. Please try again.';
        } finally {
            this.busy = false;
        }
    },

    cancelCrop() {
        if (this.busy) return;
        this.next();
    },

    removePhoto(photo) {
        URL.revokeObjectURL(photo.url);
        this.previews = this.previews.filter(item => item !== photo);
        this.syncFiles();
    },

    syncFiles() {
        const transfer = new DataTransfer();
        this.previews.forEach(photo => transfer.items.add(photo.file));
        this.$refs.photoFiles.files = transfer.files;
    },

    init() {
        this.$el.closest('form').addEventListener('submit', event => {
            if (this.current || this.busy) event.preventDefault();
        });
    },

    destroy() {
        this.previews.forEach(photo => URL.revokeObjectURL(photo.url));
    },
});
