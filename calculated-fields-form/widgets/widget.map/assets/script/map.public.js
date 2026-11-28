$.fbuilder.controls['fmap_widget'] = function () { };
$.extend(
	true,
	$.fbuilder.controls['fmap_widget'].prototype,
	$.fbuilder.controls['ffields'].prototype,
	{
		title: "Map",
		ftype: "fmap_widget",

		map_width: '100%',
		map_height: '350px',
		map_provider: 'public',
		map_provider_url: '',

		// Center and bounding.
		pin_title: '',
		latitude: '',
		longitude: '',
		zoom: '',
		radius: '',

		allow_user_pin: true,
		user_pin_color: '#ff0000',
		associated_address_field: '',

		// Point currently selected by the user in the map (public API: getPin() / cff-map-pin-changed).
		pin: null,

		init: function () {
			let me = this;
			me.map_width = String(me.map_width).trim();
			me.map_height = String(me.map_height).trim();

			if (me.map_width === '') me.map_width = '100%';
			else if (!isNaN(me.map_width * 1)) me.map_width += 'px';

			if (me.map_height === '') me.map_height = '350px';
			else if (!isNaN(me.map_height * 1)) me.map_height += 'px';

			me.map_provider = String(me.map_provider || 'public').trim().toLowerCase();
			me.map_provider_url = String(me.map_provider_url || '').trim();
			if (me.map_provider !== 'public') {
				let validUrl = false;
				try {
					if (me.map_provider_url !== '') {
						let parsed = new URL(me.map_provider_url);
						let hasValidProtocol = parsed.protocol === 'https:' || parsed.protocol === 'http:';
						validUrl = hasValidProtocol;
					}
				} catch (err) {
					validUrl = false;
				}

				if (!validUrl) {
					me.map_provider = 'public';
					me.map_provider_url = '';
				}
			}

			me.latitude = parseFloat(me.latitude);
			if (isNaN(me.latitude) || me.latitude < -90 || me.latitude > 90) {
				me.latitude = 0;
			}
			me.longitude = parseFloat(me.longitude);
			if (isNaN(me.longitude) || me.longitude < -180 || me.longitude > 180) {
				me.longitude = 0;
			}

			me.zoom = parseInt(me.zoom, 10);
			if (isNaN(me.zoom)) {
				me.zoom = 13;
			}

			me.radius = parseFloat(me.radius);
			if (isNaN(me.radius) || me.radius < 0) {
				me.radius = 0;
			}

			me.allow_user_pin = (me.allow_user_pin === true || me.allow_user_pin === 1 || me.allow_user_pin === '1' || me.allow_user_pin === 'true');
			me.user_pin_color = me.user_pin_color || '#ff0000';
			me.associated_address_field = me.associated_address_field || '';
		},

		show: function () {
			let me = this;

			return '<div class="fields ' + cff_esc_attr(me.csslayout) + ' ' + me.name + ' cff-map-widget" id="field' + me.form_identifier + '-' + me.index + '" style="' + cff_esc_attr(me.getCSSComponent('container')) + '"><label for="' + me.name + '" style="' + cff_esc_attr(me.getCSSComponent('label')) + '">' + cff_sanitize(me.title, true) + '</label><div class="dfield">' +

				'<div id="' + me.name + '" class="cff-map-container" style="width:' + cff_esc_attr(me.map_width) + ';height:' + cff_esc_attr(me.map_height) + ';' + cff_esc_attr(this.getCSSComponent('map_container')) + '"></div>' +

				'<span class="uh" style="' + cff_esc_attr(this.getCSSComponent('help')) + '">' + cff_sanitize(this.userhelp, true) + '</span></div><div class="clearer"></div></div>';
		},

		after_show: function () {
			let me = this;
			if (typeof L === 'undefined') {
				var link = document.createElement('link');
				link.rel = 'stylesheet';
				link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
				document.head.appendChild(link);

				var script = document.createElement('script');
				script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
				script.onload = function () { me._initMap(); };
				document.head.appendChild(script);
			} else {
				me._initMap();
			}
		},

		_initMap: function () {
			let me = this;
			me._mapReady = false;
			var mapContainer = document.getElementById(me.name);
			if (!mapContainer) return;

			if (me.latitude === '' || isNaN(me.latitude)) me.latitude = 0;
			if (me.longitude === '' || isNaN(me.longitude)) me.longitude = 0;
			if (me.zoom === '' || isNaN(me.zoom)) me.zoom = 13;

			me._map = L.map(me.name).setView([me.latitude, me.longitude], me.zoom);
			L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
				attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
			}).addTo(me._map);

			me._userMarker = null;
			me._userPinIcon = null;

			if (me.latitude != 0 || me.longitude != 0) {
				me._setCenterMarker(me.latitude, me.longitude);
			}

			if (me.radius > 0) {
				me._radiusCircle = L.circle([me.latitude, me.longitude], me._radiusOptions()).addTo(me._map);
			}

			if (me.allow_user_pin) {
				me._userPinIcon = me._createUserPinIcon();

				me._map.on('click', function (e) {
					if (me.radius > 0 && me._map.distance(e.latlng, [me.latitude, me.longitude]) > me.radius) return;
					me._placeUserMarker(e.latlng.lat, e.latlng.lng);
					me._handleMarkerClick(e.latlng);
				});

				if (me.associated_address_field) {
					var addrField = getField(me.associated_address_field, me.form_identifier);
					if (addrField) {
						addrField.jQueryRef().find(':input').on('change', function () {
							if (me.triggeredByMap) { me.triggeredByMap = false; return; }
							var addr = addrField.val(true, true);
							if (addr && addr.trim()) {
								me._geocodeAddress(addr, function (lat, lng) {
									if (lat && lng) {
										me._placeUserMarker(lat, lng);
										me._map.setView([lat, lng], me.zoom);
										me._setPin(lat, lng, 'address', addr);
										me._emitPin();
									}
								});
							}
						});
					}
				}
			}

			var checkAndInvalidate = function () {
				var rect = mapContainer.getBoundingClientRect();
				if (rect.width > 0 && rect.height > 0) {
					me._map.invalidateSize();
					observer.disconnect();
				}
			};

			if (!mapContainer.offsetParent) {
				var observer = new MutationObserver(checkAndInvalidate);
				observer.observe(document.body, { childList: true, subtree: true, attributes: true });
			}

			me._mapReady = true;
			$(document).trigger('cff-map-ready', [me]);
		},

		_handleMarkerClick: function (latlng, source) {
			let me = this;
			if (!source) {
				source = 'click';
			}
			me._setPin(latlng.lat, latlng.lng, source);

			// Keep the point we are about to describe, to know later whether it is still the same one.
			var pin = me.pin;
			me._reverseGeocode(latlng.lat, latlng.lng, function (address) {
				// The pin moved while the address was being resolved: this answer is obsolete.
				if (me.pin !== pin) {
					return;
				}
				if (address) {
					me.pin.address = address;
					if (me.associated_address_field) {
						var addrField = getField(me.associated_address_field, me.form_identifier);
						if (addrField) {
							me.triggeredByMap = true;
							addrField.setVal(address);
							me.triggeredByMap = false;
						}
					}
				}
				me._emitPin();
			});
		},

		_handleMarkerDrag: function (latlng) {
			this._handleMarkerClick(latlng, 'drag');
		},

		/**
		 * Returns the point selected by the user in the map:
		 * {lat, lng, address, source, form_identifier, name}.
		 * Returns null while the user has not selected any point yet.
		 */
		getPin: function () {
			if (!this.pin) {
				return null;
			}
			return $.extend({}, this.pin);
		},

		/**
		 * Tells whether the map has finished initializing.
		 * The 'cff-map-ready' event is fired at that same moment.
		 */
		isMapReady: function () {
			return (this._mapReady === true);
		},

		/**
		 * Moves the map center and the central pin to the given coordinates.
		 * Returns false when the coordinates are not valid.
		 */
		setCenterLatLng: function (lat, lng) {
			let me = this;
			lat = parseFloat(lat);
			lng = parseFloat(lng);
			if (isNaN(lat) || lat < -90 || lat > 90) return false;
			if (isNaN(lng) || lng < -180 || lng > 180) return false;
			me.latitude = lat;
			me.longitude = lng;
			if (!me._map) return true;
			me._setCenterMarker(lat, lng);
			if (me._radiusCircle) {
				me._radiusCircle.setLatLng([lat, lng]);
			}
			let zoom = (typeof me._map.getZoom === 'function') ? me._map.getZoom() : me.zoom;
			me._map.setView([lat, lng], zoom);
			return true;
		},

		/**
		 * Sets the title of the central pin, and updates its popup.
		 */
		setCenterTitle: function (title) {
			let me = this;
			me.pin_title = (title === null || typeof title === 'undefined') ? '' : String(title);
			if (!me._centerMarker) return true;
			me._centerMarker.options.title = me.pin_title;
			if (me.pin_title) {
				me._centerMarker.bindPopup(me.pin_title).openPopup();
			} else {
				if (typeof me._centerMarker.unbindPopup === 'function') me._centerMarker.unbindPopup();
				if (typeof me._centerMarker.closePopup === 'function') me._centerMarker.closePopup();
			}
			return true;
		},

		/**
		 * Sets the radius, in meters, of the circle that bounds the selectable area.
		 * A radius of 0 removes the circle and disables the restriction.
		 */
		setBoundingRadius: function (radius) {
			let me = this;
			radius = parseFloat(radius);
			if (isNaN(radius) || radius < 0) radius = 0;
			me.radius = radius;
			if (!me._map) return true;
			if (radius <= 0) {
				if (me._radiusCircle) {
					me._map.removeLayer(me._radiusCircle);
					me._radiusCircle = null;
				}
				return true;
			}
			if (me._radiusCircle) {
				me._radiusCircle.setRadius(radius);
				me._radiusCircle.setLatLng([me.latitude, me.longitude]);
			} else {
				me._radiusCircle = L.circle([me.latitude, me.longitude], me._radiusOptions()).addTo(me._map);
			}
			return true;
		},

		/**
		 * Sets the default zoom level of the map.
		 * Returns false when the zoom is not a valid number.
		 */
		setDefaultMapZoom: function (zoom) {
			let me = this;
			zoom = parseInt(zoom, 10);
			if (isNaN(zoom)) return false;
			me.zoom = zoom;
			if (me._map && typeof me._map.setZoom === 'function') {
				me._map.setZoom(zoom);
			}
			return true;
		},

		/**
		 * Places the user pin at the given coordinates.
		 * Respects the bounding radius and the 'allow user pin' setting.
		 * Returns false when the pin cannot be placed.
		 */
		setUserPin: function (lat, lng) {
			let me = this;
			lat = parseFloat(lat);
			lng = parseFloat(lng);
			if (isNaN(lat) || lat < -90 || lat > 90) return false;
			if (isNaN(lng) || lng < -180 || lng > 180) return false;
			if (!me.allow_user_pin) return false;
			if (!me._map) return false;
			if (me.radius > 0 && me._map.distance([lat, lng], [me.latitude, me.longitude]) > me.radius) return false;

			me._placeUserMarker(lat, lng);
			me._setPin(lat, lng, 'programmatic', '');

			me._reverseGeocode(lat, lng, function (address) {
				// The pin may have moved while the address was being resolved.
				if (!me.pin || me.pin.lat !== lat || me.pin.lng !== lng) return;
				if (address) {
					me.pin.address = address;
					if (me.associated_address_field) {
						var addrField = getField(me.associated_address_field, me.form_identifier);
						if (addrField) {
							me.triggeredByMap = true;
							addrField.setVal(address);
							me.triggeredByMap = false;
						}
					}
				}
				me._emitPin();
			});
			return true;
		},

		/**
		 * Creates the user pin when it does not exist yet, or moves it.
		 */
		_placeUserMarker: function (lat, lng) {
			let me = this;
			if (!me._userPinIcon) {
				me._userPinIcon = me._createUserPinIcon();
			}
			if (me._userMarker) {
				me._userMarker.setLatLng([lat, lng]);
				return me._userMarker;
			}
			me._userMarker = L.marker([lat, lng], { icon: me._userPinIcon, draggable: true }).addTo(me._map);
			me._userMarker.on('dragend', function (ev) { me._handleMarkerDrag(ev.target.getLatLng()); });
			return me._userMarker;
		},

		/**
		 * Icon of the user pin.
		 */
		_createUserPinIcon: function () {
			return L.divIcon({
				className: 'cff-user-pin-icon',
				html: '<div style="background-color:' + this.user_pin_color + ';width:24px;height:24px;border-radius:50%;border:2px solid white;box-shadow:0 0 5px rgba(0,0,0,0.5);"></div>',
				iconSize: [24, 24],
				iconAnchor: [12, 12]
			});
		},

		/**
		 * Creates the central pin when it does not exist yet, or moves it.
		 */
		_setCenterMarker: function (lat, lng) {
			let me = this;
			if (me._centerMarker) {
				me._centerMarker.setLatLng([lat, lng]);
				return me._centerMarker;
			}
			var titleAttr = me.pin_title ? { title: me.pin_title } : {};
			me._centerMarker = L.marker([lat, lng], titleAttr).addTo(me._map);
			if (me.pin_title) me._centerMarker.bindPopup(me.pin_title).openPopup();
			return me._centerMarker;
		},

		/**
		 * Style of the circle that bounds the selectable area.
		 */
		_radiusOptions: function () {
			return {
				radius: this.radius,
				color: '#0066ff',
				weight: 2,
				opacity: 0.6,
				fillColor: '#0066ff',
				fillOpacity: 0.1
			};
		},

		_setPin: function (lat, lng, source, address) {
			this.pin = {
				lat: lat,
				lng: lng,
				address: address || '',
				source: source,
				form_identifier: this.form_identifier,
				name: this.name
			};
		},

		_emitPin: function () {
			$(document).trigger('cff-map-pin-changed', [$.extend({}, this.pin)]);
		},

		_getGeocodingUrl: function () {
			let me = this;
			if (me.map_provider !== 'public' && me.map_provider_url) {
				return me.map_provider_url.replace(/\/$/, '');
			}
			return '';
		},

		_reverseGeocode: function (lat, lng, callback) {
			let me = this;
			var customUrl = me._getGeocodingUrl();

			var tryReverseGeocode = function (baseUrl, onSuccess, onFail) {
				var url = baseUrl + '/reverse?format=json&lat=' + lat + '&lon=' + lng;
				fetch(url)
					.then(function (response) { return response.json(); })
					.then(function (data) {
						if (data && data.display_name) {
							onSuccess(data.display_name);
						} else {
							onFail();
						}
					})
					.catch(function () { onFail(); });
			};

			var nominatimFallback = function () {
				tryReverseGeocode('https://nominatim.openstreetmap.org', function (result) {
					callback(result);
				}, function () {
					tryReverseGeocode('https://photon.komoot.io', function (result) {
						callback(result);
					}, function () {
						callback('');
					});
				});
			};

			if (customUrl) {
				tryReverseGeocode(customUrl, function (result) {
					callback(result);
				}, function () {
					nominatimFallback();
				});
			} else {
				nominatimFallback();
			}
		},

		_geocodeAddress: function (address, callback) {
			let me = this;
			var customUrl = me._getGeocodingUrl();

			var tryGeocode = function (baseUrl, onSuccess, onFail) {
				var url = baseUrl + '/search?format=json&q=' + encodeURIComponent(address);
				fetch(url)
					.then(function (response) { return response.json(); })
					.then(function (data) {
						if (data && data.length > 0) {
							onSuccess(parseFloat(data[0].lat), parseFloat(data[0].lon));
						} else {
							onFail();
						}
					})
					.catch(function () { onFail(); });
			};

			var nominatimFallback = function () {
				tryGeocode('https://nominatim.openstreetmap.org', function (lat, lng) {
					callback(lat, lng);
				}, function () {
					tryGeocode('https://photon.komoot.io', function (lat, lng) {
						callback(lat, lng);
					}, function () {
						callback(null, null);
					});
				});
			};

			if (customUrl) {
				tryGeocode(customUrl, function (lat, lng) {
					callback(lat, lng);
				}, function () {
					nominatimFallback();
				});
			} else {
				nominatimFallback();
			}
		},

	});