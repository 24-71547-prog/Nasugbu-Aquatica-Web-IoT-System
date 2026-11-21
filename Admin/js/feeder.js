(function () {
    'use strict';

    var apiBase = '../../api/';
    var message = document.getElementById('feeder-message');
    var statusPill = document.getElementById('feeder-status-pill');
    var feedButton = document.getElementById('feed-now-button');
    var alarmForm = document.getElementById('alarm-form');
    var alarmList = document.getElementById('alarm-list');
    var history = document.getElementById('feeder-history');
    var temperatureReading = document.getElementById('temperature-reading');
    var humidityReading = document.getElementById('humidity-reading');

    function formatTime(value) {
        if (!value) {
            return 'No alarm';
        }
        var parts = String(value).split(':');
        var hours = Number(parts[0]);
        var minutes = parts[1] || '00';
        var suffix = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12 || 12;
        return String(hours).padStart(2, '0') + ':' + minutes + ' ' + suffix;
    }

    function formatDateTime(value) {
        if (!value) {
            return 'Not yet';
        }
        var date = new Date(String(value).replace(' ', 'T'));
        return isNaN(date.getTime()) ? value : date.toLocaleTimeString([], {
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function showMessage(text, isError) {
        message.textContent = text || '';
        message.style.color = isError ? '#b8615b' : '#218c68';
    }

    function setStatus(state, online) {
        var label = 'Ready';
        var className = 'status-ready';
        if (!online) {
            label = 'Offline';
            className = 'status-offline';
        } else if (state === 'waiting') {
            label = 'Waiting for feeder';
            className = 'status-waiting';
        } else if (state === 'feeding') {
            label = 'Feeding...';
            className = 'status-feeding';
        }
        statusPill.className = 'feeder-status ' + className;
        statusPill.textContent = '';
        var dot = document.createElement('span');
        statusPill.appendChild(dot);
        statusPill.appendChild(document.createTextNode(label));
        feedButton.disabled = !online || state === 'waiting' || state === 'feeding';
    }

    function renderHistory(items) {
        history.textContent = '';
        if (!items.length) {
            var empty = document.createElement('div');
            empty.className = 'empty-feeder';
            empty.textContent = 'No feeding history yet.';
            history.appendChild(empty);
            return;
        }
        items.forEach(function (item) {
            var row = document.createElement('div');
            row.className = 'history-row';
            var info = document.createElement('div');
            info.className = 'history-info';
            var strong = document.createElement('strong');
            strong.textContent = formatDateTime(item.done_at || item.created_at);
            info.appendChild(strong);
            var badges = document.createElement('div');
            var source = document.createElement('span');
            source.className = 'source-badge';
            source.textContent = item.source === 'schedule' ? 'Alarm' : 'Manual';
            var status = document.createElement('span');
            status.className = 'history-status status-' + (item.status === 'done' ? 'fed' : item.status);
            status.textContent = item.status === 'done' ? 'Fed' : (item.status === 'expired' ? 'Missed' : 'Waiting');
            badges.appendChild(source);
            badges.appendChild(status);
            row.appendChild(info);
            row.appendChild(badges);
            history.appendChild(row);
        });
    }

    function renderSchedules(items) {
        alarmList.textContent = '';
        if (!items.length) {
            var empty = document.createElement('div');
            empty.className = 'empty-feeder';
            empty.textContent = 'No alarms set. Add one above.';
            alarmList.appendChild(empty);
            return;
        }
        items.forEach(function (item) {
            var row = document.createElement('div');
            row.className = 'alarm-row';
            var info = document.createElement('div');
            info.className = 'alarm-info';
            var time = document.createElement('strong');
            time.textContent = formatTime(item.feed_time);
            info.appendChild(time);
            var actions = document.createElement('div');
            actions.className = 'alarm-actions';
            var toggleLabel = document.createElement('label');
            toggleLabel.className = 'form-check form-switch mb-0';
            var toggle = document.createElement('input');
            toggle.className = 'form-check-input';
            toggle.type = 'checkbox';
            toggle.checked = Boolean(item.is_enabled);
            toggle.setAttribute('aria-label', 'Enable alarm at ' + formatTime(item.feed_time));
            toggle.addEventListener('change', function () {
                updateSchedule('toggle', item.id);
            });
            toggleLabel.appendChild(toggle);
            var remove = document.createElement('button');
            remove.className = 'alarm-delete';
            remove.type = 'button';
            remove.textContent = 'Delete';
            remove.addEventListener('click', function () {
                if (window.confirm('Delete this alarm?')) {
                    updateSchedule('delete', item.id);
                }
            });
            actions.appendChild(toggleLabel);
            actions.appendChild(remove);
            row.appendChild(info);
            row.appendChild(actions);
            alarmList.appendChild(row);
        });
    }

    function refresh() {
        var sensorRequest = fetch(apiBase + 'sensor_status.php', { cache: 'no-store' })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Sensor status request failed');
                }
                return response.json();
            })
            .then(function (sensors) {
                if (temperatureReading) {
                    temperatureReading.textContent = sensors.temperature === null ? '--' : Number(sensors.temperature).toFixed(1);
                }
                if (humidityReading) {
                    humidityReading.textContent = sensors.humidity === null ? '--' : Number(sensors.humidity).toFixed(1);
                }
            })
            .catch(function () {
                if (temperatureReading) temperatureReading.textContent = '--';
                if (humidityReading) humidityReading.textContent = '--';
            });

        return Promise.all([
            fetch(apiBase + 'feeder_status.php', { cache: 'no-store' }).then(function (response) {
                if (!response.ok) {
                    throw new Error('Status request failed');
                }
                return response.json();
            }),
            fetch(apiBase + 'feeder_schedules.php', { cache: 'no-store' }).then(function (response) {
                if (!response.ok) {
                    throw new Error('Schedule request failed');
                }
                return response.json();
            })
        ]).then(function (results) {
            var status = results[0];
            var schedules = results[1];
            setStatus(status.state, status.online);
            document.getElementById('last-fed').textContent = status.last_fed ?
                formatDateTime(status.last_fed.time) + ' (' + (status.last_fed.source === 'schedule' ? 'Alarm' : 'Manual') + ')' :
                'No feeding yet';
            document.getElementById('next-feed').textContent = formatTime(status.next_feed);
            renderHistory(status.history || []);
            renderSchedules(schedules.schedules || []);
        }).catch(function () {
            setStatus('idle', false);
            showMessage('Feeder service unavailable.', true);
        });
    }

    function updateSchedule(action, id) {
        var data = new FormData();
        data.append('action', action);
        data.append('id', id);
        fetch(apiBase + 'feeder_schedules.php', { method: 'POST', body: data })
            .then(function (response) { return response.json(); })
            .then(function (result) {
                if (!result.ok) {
                    throw new Error(result.error || 'Could not update alarm.');
                }
                showMessage('Alarm updated.', false);
                renderSchedules(result.schedules || []);
            })
            .catch(function (error) { showMessage(error.message, true); refresh(); });
    }

    feedButton.addEventListener('click', function () {
        if (!window.confirm('Feed the fish now?')) {
            return;
        }
        feedButton.disabled = true;
        fetch(apiBase + 'feeder_feed_now.php', { method: 'POST' })
            .then(function (response) { return response.json(); })
            .then(function (result) {
                if (!result.ok) {
                    throw new Error(result.error || 'Could not start feeding.');
                }
                showMessage('Feed command queued.', false);
                refresh();
            })
            .catch(function (error) {
                showMessage(error.message, true);
                refresh();
            });
    });

    alarmForm.addEventListener('submit', function (event) {
        event.preventDefault();
        var data = new FormData(alarmForm);
        data.append('action', 'add');
        fetch(apiBase + 'feeder_schedules.php', { method: 'POST', body: data })
            .then(function (response) { return response.json(); })
            .then(function (result) {
                if (!result.ok) {
                    throw new Error(result.error || 'Could not add alarm.');
                }
                alarmForm.reset();
                showMessage('Alarm added.', false);
                renderSchedules(result.schedules || []);
            })
            .catch(function (error) { showMessage(error.message, true); });
    });

    refresh();
    window.setInterval(refresh, 3000);
}());
