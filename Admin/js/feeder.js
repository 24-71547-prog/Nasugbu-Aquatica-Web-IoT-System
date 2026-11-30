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
    var deviceStatus = document.getElementById('device-status');
    var deviceUpdated = document.getElementById('device-updated');
    var phValue = document.getElementById('ph-value');
    var phMarker = document.getElementById('ph-marker');
    var sensorTimer = null;
    var feederTimer = null;
    var alarmTimer = null;
    var sensorInFlight = false;
    var sensorRefreshPending = false;
    var feederInFlight = false;
    var feederRefreshPending = false;

    function fetchJson(url, options) {
        var controller = new AbortController();
        var timeout = window.setTimeout(function () {
            controller.abort();
        }, 2500);
        var requestOptions = Object.assign({}, options || {}, {
            cache: 'no-store',
            signal: controller.signal
        });

        return fetch(url, requestOptions).then(function (response) {
            if (!response.ok) {
                throw new Error('Request failed (' + response.status + ')');
            }
            return response.json();
        }).finally(function () {
            window.clearTimeout(timeout);
        });
    }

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

    function setReadingStatus(element, label, className) {
        var nextClassName = 'reading-status ' + className;
        if (element.className === nextClassName && element.textContent.trim() === label) {
            return;
        }
        element.className = nextClassName;
        element.textContent = '';
        var dot = document.createElement('span');
        element.appendChild(dot);
        element.appendChild(document.createTextNode(label));
    }

    function renderPh(value, age) {
        if (value === null || age === null || age > 10 || !isFinite(Number(value))) {
            phValue.textContent = 'No data';
            setReadingStatus(document.getElementById('ph-status'), 'No data', 'status-offline');
            return;
        }

        var ph = Number(value);
        phValue.textContent = ph.toFixed(2);
        phMarker.style.left = (Math.max(0, Math.min(14, ph)) / 14 * 100) + '%';
        if (ph >= 6.5 && ph <= 8) {
            setReadingStatus(document.getElementById('ph-status'), 'Normal', 'status-good');
        } else if ((ph >= 6 && ph < 6.5) || (ph > 8 && ph <= 8.5)) {
            setReadingStatus(document.getElementById('ph-status'), 'Warning', 'status-warning');
        } else {
            setReadingStatus(document.getElementById('ph-status'), 'Danger', 'status-danger');
        }
    }

    function renderReading(value, age, element, statusElement) {
        if (!element) {
            return;
        }
        if (value === null || age === null || age > 10 || !isFinite(Number(value))) {
            element.textContent = 'No data';
            if (statusElement) {
                setReadingStatus(statusElement, 'No data', 'status-offline');
            }
            return;
        }
        element.textContent = Number(value).toFixed(1);
        if (statusElement) {
            setReadingStatus(statusElement, 'Normal', 'status-good');
        }
    }

    function renderSensors(data) {
        renderReading(data.temperature, data.temperature_age, temperatureReading,
            document.getElementById('temperature-status'));
        renderReading(data.humidity, data.humidity_age, humidityReading,
            document.getElementById('humidity-status'));
        renderPh(data.ph, data.ph_age);

        var online = data.age_seconds !== null && Number(data.age_seconds) <= 5;
        deviceStatus.classList.toggle('status-offline', !online);
        deviceStatus.querySelector('strong').textContent = online ? 'Live' : 'Device offline';
        if (data.created_at) {
            var updatedDate = new Date(String(data.created_at).replace(' ', 'T'));
            var updatedTime = isNaN(updatedDate.getTime())
                ? '--:--:--'
                : String(updatedDate.getHours()).padStart(2, '0') + ':' +
                    String(updatedDate.getMinutes()).padStart(2, '0') + ':' +
                    String(updatedDate.getSeconds()).padStart(2, '0');
            deviceUpdated.textContent = 'Updated ' + updatedTime;
        } else {
            deviceUpdated.textContent = 'Updated --:--:--';
        }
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

    function pollSensors() {
        if (document.hidden) {
            return;
        }
        if (sensorInFlight) {
            sensorRefreshPending = true;
            return;
        }
        window.clearTimeout(sensorTimer);
        sensorTimer = null;
        sensorInFlight = true;
        fetchJson(apiBase + 'latest.php').then(function (data) {
            renderSensors(data);
            return true;
        }).catch(function () {
            return false;
        }).then(function (success) {
            sensorInFlight = false;
            if (sensorRefreshPending && !document.hidden) {
                sensorRefreshPending = false;
                pollSensors();
            } else if (!document.hidden) {
                scheduleSensorPoll(success ? 1000 : 5000);
            }
        });
    }

    function scheduleSensorPoll(delay) {
        window.clearTimeout(sensorTimer);
        sensorTimer = window.setTimeout(function () {
            sensorTimer = null;
            pollSensors();
        }, delay);
    }

    function pollFeederStatus() {
        if (feederInFlight) {
            feederRefreshPending = true;
            return;
        }
        window.clearTimeout(feederTimer);
        feederTimer = null;
        feederInFlight = true;
        fetchJson(apiBase + 'feeder_status.php').then(function (status) {
            setStatus(status.state, status.online);
            document.getElementById('last-fed').textContent = status.last_fed ?
                formatDateTime(status.last_fed.time) + ' (' + (status.last_fed.source === 'schedule' ? 'Alarm' : 'Manual') + ')' :
                'No feeding yet';
            document.getElementById('next-feed').textContent = formatTime(status.next_feed);
            renderHistory(status.history || []);
        }).catch(function () {
            setStatus('idle', false);
            showMessage('Feeder service unavailable.', true);
        }).finally(function () {
            feederInFlight = false;
            if (feederRefreshPending) {
                feederRefreshPending = false;
                pollFeederStatus();
            } else {
                feederTimer = window.setTimeout(pollFeederStatus, 1500);
            }
        });
    }

    function loadSchedules() {
        return fetchJson(apiBase + 'feeder_schedules.php').then(function (result) {
            renderSchedules(result.schedules || []);
        }).catch(function () {
            showMessage('Could not load alarms.', true);
        });
    }

    function scheduleAlarmRefresh() {
        window.clearTimeout(alarmTimer);
        alarmTimer = window.setTimeout(function () {
            loadSchedules().finally(scheduleAlarmRefresh);
        }, 10000);
    }

    function refreshAfterAlarmChange() {
        loadSchedules();
        scheduleAlarmRefresh();
    }

    function updateSchedule(action, id) {
        var data = new FormData();
        data.append('action', action);
        data.append('id', id);
        fetchJson(apiBase + 'feeder_schedules.php', { method: 'POST', body: data })
            .then(function (result) {
                if (!result.ok) {
                    throw new Error(result.error || 'Could not update alarm.');
                }
                showMessage('Alarm updated.', false);
                renderSchedules(result.schedules || []);
                scheduleAlarmRefresh();
            })
            .catch(function (error) {
                showMessage(error.message, true);
                refreshAfterAlarmChange();
            });
    }

    feedButton.addEventListener('click', function () {
        if (!window.confirm('Feed the fish now?')) {
            return;
        }
        feedButton.disabled = true;
        fetchJson(apiBase + 'feeder_feed_now.php', { method: 'POST' })
            .then(function (result) {
                if (!result.ok) {
                    throw new Error(result.error || 'Could not start feeding.');
                }
                showMessage('Feed command queued.', false);
                pollFeederStatus();
            })
            .catch(function (error) {
                showMessage(error.message, true);
                pollFeederStatus();
            });
    });

    alarmForm.addEventListener('submit', function (event) {
        event.preventDefault();
        var data = new FormData(alarmForm);
        data.append('action', 'add');
        fetchJson(apiBase + 'feeder_schedules.php', { method: 'POST', body: data })
            .then(function (result) {
                if (!result.ok) {
                    throw new Error(result.error || 'Could not add alarm.');
                }
                alarmForm.reset();
                showMessage('Alarm added.', false);
                renderSchedules(result.schedules || []);
                scheduleAlarmRefresh();
            })
            .catch(function (error) {
                showMessage(error.message, true);
                refreshAfterAlarmChange();
            });
    });

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            window.clearTimeout(sensorTimer);
            sensorTimer = null;
        } else {
            window.clearTimeout(sensorTimer);
            sensorTimer = null;
            pollSensors();
        }
    });

    pollSensors();
    pollFeederStatus();
    loadSchedules().finally(scheduleAlarmRefresh);
}());
