(() => {
    const form = document.getElementById('booking-form');
    const service = form.elements.service_id;
    const staff = form.elements.staff_id;
    const date = form.elements.date;
    const time = form.elements.time;
    const slots = document.getElementById('time-slots');
    const message = document.getElementById('booking-message');
    let staffRequest = 0;
    let slotRequest = 0;
    let submitting = false;

    function endTime(start, duration) {
        const [hours, minutes] = start.split(':').map(Number);
        const end = hours * 60 + minutes + Number(duration);
        return [Math.floor(end / 60), end % 60].map(value => String(value).padStart(2, '0')).join(':');
    }

    function updateSummary() {
        const option = service.selectedOptions[0];
        const {name, price, duration} = option.dataset;
        document.getElementById('sum-name').textContent = name || 'Chưa chọn liệu trình';
        document.getElementById('sum-meta').textContent = name
            ? [price, duration + ' phút'].join(' · ')
            : 'Giá và thời lượng sẽ hiện khi bạn chọn.';
        document.getElementById('sum-time').textContent = time.value
            ? 'Giờ hẹn: ' + time.value + ' – ' + endTime(time.value, duration)
            : '';
    }

    function showError(text) {
        message.className = text ? 'alert alert-error' : '';
        message.textContent = text;
    }

    async function loadStaff() {
        const request = ++staffRequest;
        const serviceId = service.value;
        staff.replaceChildren(new Option(serviceId ? 'Đang tải…' : 'Chọn liệu trình trước', ''));
        staff.disabled = true;
        loadTimeSlots();
        if (!serviceId) return;

        try {
            const response = await fetch(SITE_URL + '/api/get_staff.php?service_id=' + serviceId);
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (request !== staffRequest) return;
            staff.replaceChildren(new Option(data.staff.length ? 'Chọn chuyên viên' : 'Chưa có chuyên viên', ''));
            data.staff.forEach(person => staff.add(new Option(person.full_name, person.id)));
        } catch {
            if (request === staffRequest) staff.replaceChildren(new Option('Lỗi tải. Chọn lại liệu trình.', ''));
        } finally {
            if (request === staffRequest) staff.disabled = submitting;
        }
    }

    function addButton(label, action, selected) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'time-slot-btn';
        button.textContent = label;
        if (selected !== undefined) button.setAttribute('aria-pressed', selected);
        button.addEventListener('click', action);
        slots.append(button);
        return button;
    }

    async function loadTimeSlots() {
        const request = ++slotRequest;
        time.value = '';
        updateSummary();
        if (!service.value || !staff.value || !date.value) {
            slots.textContent = 'Chọn liệu trình, chuyên viên và ngày.';
            return;
        }

        slots.textContent = 'Đang tải khung giờ…';
        const query = new URLSearchParams({service_id: service.value, staff_id: staff.value, date: date.value, suggest: '1'});
        try {
            const response = await fetch(SITE_URL + '/api/check_availability.php?' + query);
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (request !== slotRequest) return;
            slots.replaceChildren();
            if (!data.slots.length) {
                const note = document.createElement('p');
                note.textContent = data.suggestions.length
                    ? 'Ngày này đã hết chỗ. Chọn một ngày khác còn trống:'
                    : 'Không tìm thấy giờ trống trong 14 ngày tiếp theo. Hãy chọn ngày hoặc chuyên viên khác.';
                slots.append(note);
                data.suggestions.forEach(suggestion => {
                    addButton(suggestion.date.split('-').reverse().join('/') + ' · từ ' + suggestion.first_slot, () => {
                        date.value = suggestion.date;
                        showError('');
                        loadTimeSlots();
                    });
                });
                return;
            }
            data.slots.forEach(slot => {
                const button = addButton(slot, () => {
                    slots.querySelectorAll('button').forEach(item => {
                        item.classList.toggle('selected', item === button);
                        item.setAttribute('aria-pressed', item === button);
                    });
                    time.value = slot;
                    showError('');
                    updateSummary();
                }, false);
            });
        } catch {
            if (request !== slotRequest) return;
            slots.textContent = 'Không tải được khung giờ. ';
            addButton('Thử lại', loadTimeSlots);
        }
    }

    service.addEventListener('change', () => { showError(''); loadStaff(); });
    staff.addEventListener('change', () => { showError(''); loadTimeSlots(); });
    date.addEventListener('change', () => { showError(''); loadTimeSlots(); });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (!IS_LOGGED_IN || submitting) return;
        if (!time.value) {
            showError('Vui lòng chọn khung giờ.');
            return;
        }

        const body = new FormData(form);
        const controls = [...form.querySelectorAll('select, input, textarea, button')].filter(control => !control.disabled);
        controls.forEach(control => { control.disabled = true; });
        submitting = true;
        showError('');
        try {
            const response = await fetch(SITE_URL + '/api/book_appointment.php', {method: 'POST', body});
            const data = await response.json();
            if (response.ok && data.redirect) {
                window.location.assign(data.redirect);
                return;
            }
            showError(data.error || 'Không thể lưu lịch. Vui lòng thử lại.');
            if (response.status === 409) await loadTimeSlots();
        } catch {
            showError('Không nhận được kết quả. Hãy kiểm tra mục Lịch hẹn của tôi trước khi gửi lại.');
        } finally {
            submitting = false;
            controls.forEach(control => { control.disabled = false; });
        }
    });

    if (service.value) loadStaff();
})();

