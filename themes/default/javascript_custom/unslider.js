// jquery.event.move
//
// 1.3.1
//
// Stephen Band
//
// Triggers 'movestart', 'move' and 'moveend' events after
// mousemoves following a mousedown cross a distance threshold,
// similar to the native 'dragstart', 'drag' and 'dragend' events.
// Move events are throttled to animation frames. Move event objects
// have the properties:
//
// pageX:
// pageY:   Page coordinates of pointer.
// startX:
// startY:  Page coordinates of pointer at movestart.
// distX:
// distY:  Distance the pointer has moved since movestart.
// deltaX:
// deltaY:  Distance the finger has moved since last event.
// velocityX:
// velocityY:  Average velocity over last few events.


(function (module) {
	if (typeof define === 'function' && define.amd) {
		// AMD. Register as an anonymous module.
		define(['jquery'], module);
	} else {
		// Browser globals
		module(jQuery);
	}
})(function(jQuery, undefined){

	var // Number of pixels a pressed pointer travels before movestart
	    // event is fired.
	    threshold = 6,
	
	    add = jQuery.event.add,
	
	    remove = jQuery.event.remove,

	    // Just sugar, so we can have arguments in the same order as
	    // add and remove.
	    trigger = function(node, type, data) {
	    	jQuery.event.trigger(type, data, node);
	    },

	    // Shim for requestAnimationFrame, falling back to timer. See:
	    // see http://paulirish.com/2011/requestanimationframe-for-smart-animating/
	    requestFrame = (function(){
	    	return (
	    		window.requestAnimationFrame ||
	    		window.webkitRequestAnimationFrame ||
	    		window.mozRequestAnimationFrame ||
	    		window.oRequestAnimationFrame ||
	    		window.msRequestAnimationFrame ||
	    		function(fn, element){
	    			return window.setTimeout(function(){
	    				fn();
	    			}, 25);
	    		}
	    	);
	    })(),
	    
	    ignoreTags = {
	    	textarea: true,
	    	input: true,
	    	select: true,
		button: true,
		video: true,
		audio: true
	    },
	    
	    mouseevents = {
	    	move: 'mousemove',
	    	cancel: 'mouseup dragstart',
	    	end: 'mouseup'
	    },
	    
	    touchevents = {
	    	move: 'touchmove',
	    	cancel: 'touchend',
	    	end: 'touchend'
	    };


	// Constructors
	
	function Timer(fn){
		var callback = fn,
				active = false,
				running = false;
		
		function trigger(time) {
			if (active){
				callback();
				requestFrame(trigger);
				running = true;
				active = false;
			}
			else {
				running = false;
			}
		}
		
		this.kick = function(fn) {
			active = true;
			if (!running) { trigger(); }
		};
		
		this.end = function(fn) {
			var cb = callback;
			
			if (!fn) { return; }
			
			// If the timer is not running, simply call the end callback.
			if (!running) {
				fn();
			}
			// If the timer is running, and has been kicked lately, then
			// queue up the current callback and the end callback, otherwise
			// just the end callback.
			else {
				callback = active ?
					function(){ cb(); fn(); } : 
					fn ;
				
				active = true;
			}
		};
	}


	// Functions
	
	function returnTrue() {
		return true;
	}
	
	function returnFalse() {
		return false;
	}
	
	function preventDefault(e) {
		e.preventDefault();
	}
	
	function preventIgnoreTags(e) {
		// Don't prevent interaction with form elements.
		if (ignoreTags[ e.target.tagName.toLowerCase() ]) { return; }
		
		e.preventDefault();
	}

	function isLeftButton(e) {
		// Ignore mousedowns on any button other than the left (or primary)
		// mouse button, or when a modifier key is pressed.
		return (e.which === 1 && !e.ctrlKey && !e.altKey);
	}

	function identifiedTouch(touchList, id) {
		var i, l;

		if (touchList.identifiedTouch) {
			return touchList.identifiedTouch(id);
		}
		
		// touchList.identifiedTouch() does not exist in
		// webkit yetâ€¦ we must do the search ourselves...
		
		i = -1;
		l = touchList.length;
		
		while (++i < l) {
			if (touchList[i].identifier === id) {
				return touchList[i];
			}
		}
	}

	function changedTouch(e, event) {
		var touch = identifiedTouch(e.changedTouches, event.identifier);

		// This isn't the touch you're looking for.
		if (!touch) { return; }

		// Chrome Android (at least) includes touches that have not
		// changed in e.changedTouches. That's a bit annoying. Check
		// that this touch has changed.
		if (touch.pageX === event.pageX && touch.pageY === event.pageY) { return; }

		return touch;
	}


	// Handlers that decide when the first movestart is triggered
	
	function mousedown(e){
		var data;

		if (!isLeftButton(e) || ignoreTags[e.target.tagName.toLowerCase()]) { return; }

		data = {
			target: e.target,
			startX: e.pageX,
			startY: e.pageY,
			timeStamp: e.timeStamp
		};

		add(document, mouseevents.move, mousemove, data);
		add(document, mouseevents.cancel, mouseend, data);
	}

	function mousemove(e){
		var data = e.data;

		checkThreshold(e, data, e, removeMouse);
	}

	function mouseend(e) {
		removeMouse();
	}

	function removeMouse() {
		remove(document, mouseevents.move, mousemove);
		remove(document, mouseevents.cancel, mouseend);
	}

	function touchstart(e) {
		var touch, template;

		// Don't get in the way of interaction with form elements.
		if (ignoreTags[ e.target.tagName.toLowerCase() ]) { return; }

		touch = e.changedTouches[0];
		
		// iOS live updates the touch objects whereas Android gives us copies.
		// That means we can't trust the touchstart object to stay the same,
		// so we must copy the data. This object acts as a template for
		// movestart, move and moveend event objects.
		template = {
			target: touch.target,
			startX: touch.pageX,
			startY: touch.pageY,
			timeStamp: e.timeStamp,
			identifier: touch.identifier
		};

		// Use the touch identifier as a namespace, so that we can later
		// remove handlers pertaining only to this touch.
		add(document, touchevents.move + '.' + touch.identifier, touchmove, template);
		add(document, 'touchcancel.' + touch.identifier, touchend, template);
		add(document, touchevents.cancel + '.' + touch.identifier, touchend, template);
	}

	function touchmove(e){
		var data = e.data,
		    touch = changedTouch(e, data);

		if (!touch) { return; }

		checkThreshold(e, data, touch, removeTouch);
	}

	function touchend(e) {
		var template = e.data,
		    touch = identifiedTouch(e.changedTouches, template.identifier);

		if (!touch) { return; }

		removeTouch(template.identifier);
	}

	function removeTouch(identifier) {
		remove(document, '.' + identifier, touchmove);
		remove(document, '.' + identifier, touchend);
	}


	// Logic for deciding when to trigger a movestart.

	function checkThreshold(e, template, touch, fn) {
		var distX = touch.pageX - template.startX,
		    distY = touch.pageY - template.startY;

		// Do nothing if the threshold has not been crossed.
		if ((distX * distX) + (distY * distY) < (threshold * threshold)) { return; }

		triggerStart(e, template, touch, distX, distY, fn);
	}

	function handled() {
		// this._handled should return false once, and after return true.
		this._handled = returnTrue;
		return false;
	}

	function flagAsHandled(e) {
		e._handled();
	}

	function triggerStart(e, template, touch, distX, distY, fn) {
		var node = template.target,
		    touches, time;

		touches = e.targetTouches;
		time = e.timeStamp - template.timeStamp;

		// Create a movestart object with some special properties that
		// are passed only to the movestart handlers.
		template.type = 'movestart';
		template.distX = distX;
		template.distY = distY;
		template.deltaX = distX;
		template.deltaY = distY;
		template.pageX = touch.pageX;
		template.pageY = touch.pageY;
		template.velocityX = distX / time;
		template.velocityY = distY / time;
		template.targetTouches = touches;
		template.finger = touches ?
			touches.length :
			1 ;

		// The _handled method is fired to tell the default movestart
		// handler that one of the move events is bound.
		template._handled = handled;
			
		// Pass the touchmove event so it can be prevented if or when
		// movestart is handled.
		template._preventTouchmoveDefault = function() {
			e.preventDefault();
		};

		// Trigger the movestart event.
		trigger(template.target, template);

		// Unbind handlers that tracked the touch or mouse up till now.
		fn(template.identifier);
	}


	// Handlers that control what happens following a movestart

	function activeMousemove(e) {
		var event = e.data.event,
		    timer = e.data.timer;

		updateEvent(event, e, e.timeStamp, timer);
	}

	function activeMouseend(e) {
		var event = e.data.event,
		    timer = e.data.timer;
		
		removeActiveMouse();

		endEvent(event, timer, function() {
			// Unbind the click suppressor, waiting until after mouseup
			// has been handled.
			setTimeout(function(){
				remove(event.target, 'click', returnFalse);
			}, 0);
		});
	}

	function removeActiveMouse(event) {
		remove(document, mouseevents.move, activeMousemove);
		remove(document, mouseevents.end, activeMouseend);
	}

	function activeTouchmove(e) {
		var event = e.data.event,
		    timer = e.data.timer,
		    touch = changedTouch(e, event);

		if (!touch) { return; }

		// Stop the interface from gesturing
		e.preventDefault();

		event.targetTouches = e.targetTouches;
		updateEvent(event, touch, e.timeStamp, timer);
	}

	function activeTouchend(e) {
		var event = e.data.event,
		    timer = e.data.timer,
		    touch = identifiedTouch(e.changedTouches, event.identifier);

		// This isn't the touch you're looking for.
		if (!touch) { return; }

		removeActiveTouch(event);
		if (e.type !== 'touchcancel') endEvent(event, timer);
	}

	function removeActiveTouch(event) {
		remove(document, '.' + event.identifier, activeTouchmove);
		remove(document, '.' + event.identifier, activeTouchend);
	}


	// Logic for triggering move and moveend events

	function updateEvent(event, touch, timeStamp, timer) {
		var time = timeStamp - event.timeStamp;

		event.type = 'move';
		event.distX =  touch.pageX - event.startX;
		event.distY =  touch.pageY - event.startY;
		event.deltaX = touch.pageX - event.pageX;
		event.deltaY = touch.pageY - event.pageY;
		
		// Average the velocity of the last few events using a decay
		// curve to even out spurious jumps in values.
		event.velocityX = 0.3 * event.velocityX + 0.7 * event.deltaX / time;
		event.velocityY = 0.3 * event.velocityY + 0.7 * event.deltaY / time;
		event.pageX =  touch.pageX;
		event.pageY =  touch.pageY;

		timer.kick();
	}

	function endEvent(event, timer, fn) {
		timer.end(function(){
			event.type = 'moveend';

			trigger(event.target, event);
			
			return fn && fn();
		});
	}


	// jQuery special event definition

	function setup(data, namespaces, eventHandle) {
		// Stop the node from being dragged
		//add(this, 'dragstart.move drag.move', preventDefault);
		
		// Prevent text selection and touch interface scrolling
		//add(this, 'mousedown.move', preventIgnoreTags);
		
		// Tell movestart default handler that we've handled this
		add(this, 'movestart.move', flagAsHandled);

		// Don't bind to the DOM. For speed.
		return true;
	}
	
	function teardown(namespaces) {
		remove(this, 'dragstart drag', preventDefault);
		remove(this, 'mousedown touchstart', preventIgnoreTags);
		remove(this, 'movestart', flagAsHandled);
		
		// Don't bind to the DOM. For speed.
		return true;
	}
	
	function addMethod(handleObj) {
		// We're not interested in preventing defaults for handlers that
		// come from internal move or moveend bindings
		if (handleObj.namespace === "move" || handleObj.namespace === "moveend") {
			return;
		}
		
		// Stop the node from being dragged
		add(this, 'dragstart.' + handleObj.guid + ' drag.' + handleObj.guid, preventDefault, undefined, handleObj.selector);
		
		// Prevent text selection and touch interface scrolling
		add(this, 'mousedown.' + handleObj.guid, preventIgnoreTags, undefined, handleObj.selector);
	}
	
	function removeMethod(handleObj) {
		if (handleObj.namespace === "move" || handleObj.namespace === "moveend") {
			return;
		}
		
		remove(this, 'dragstart.' + handleObj.guid + ' drag.' + handleObj.guid);
		remove(this, 'mousedown.' + handleObj.guid);
	}
	
	jQuery.event.special.movestart = {
		setup: setup,
		teardown: teardown,
		add: addMethod,
		remove: removeMethod,

		_default: function(e) {
			var template, data;
			
			// If no move events were bound to any ancestors of this
			// target, high tail it out of here.
			if (!e._handled()) { return; }

			template = {
				target: e.target,
				startX: e.startX,
				startY: e.startY,
				pageX: e.pageX,
				pageY: e.pageY,
				distX: e.distX,
				distY: e.distY,
				deltaX: e.deltaX,
				deltaY: e.deltaY,
				velocityX: e.velocityX,
				velocityY: e.velocityY,
				timeStamp: e.timeStamp,
				identifier: e.identifier,
				targetTouches: e.targetTouches,
				finger: e.finger
			};

			data = {
				event: template,
				timer: new Timer(function(time){
					trigger(e.target, template);
				})
			};
			
			if (e.identifier === undefined) {
				// We're dealing with a mouse
				// Stop clicks from propagating during a move
				add(e.target, 'click', returnFalse);
				add(document, mouseevents.move, activeMousemove, data);
				add(document, mouseevents.end, activeMouseend, data);
			}
			else {
				// We're dealing with a touch. Stop touchmove doing
				// anything defaulty.
				e._preventTouchmoveDefault();
				add(document, touchevents.move + '.' + e.identifier, activeTouchmove, data);
				add(document, 'touchcancel.' + e.identifier, activeTouchend, data);
				add(document, touchevents.end + '.' + e.identifier, activeTouchend, data);
			}
		}
	};

	jQuery.event.special.move = {
		setup: function() {
			// Bind a noop to movestart. Why? It's the movestart
			// setup that decides whether other move events are fired.
			add(this, 'movestart.move', jQuery.noop);
		},
		
		teardown: function() {
			remove(this, 'movestart.move', jQuery.noop);
		}
	};
	
	jQuery.event.special.moveend = {
		setup: function() {
			// Bind a noop to movestart. Why? It's the movestart
			// setup that decides whether other move events are fired.
			add(this, 'movestart.moveend', jQuery.noop);
		},
		
		teardown: function() {
			remove(this, 'movestart.moveend', jQuery.noop);
		}
	};

	add(document, 'mousedown.move', mousedown);
	add(document, 'touchstart.move', touchstart);

	// Make jQuery copy touch event properties over to the jQuery event
	// object, if they are not already listed. But only do the ones we
	// really need. IE7/8 do not have Array#indexOf(), but nor do they
	// have touch events, so let's assume we can ignore them.
	if (typeof Array.prototype.indexOf === 'function') {
		(function(jQuery, undefined){
			var props = ["changedTouches", "targetTouches"],
			    l = props.length;
			
			while (l--) {
				if (jQuery.event.props.indexOf(props[l]) === -1) {
					jQuery.event.props.push(props[l]);
				}
			}
		})(jQuery);
	};
});

// jQuery.event.swipe
// 0.5
// Stephen Band

// Dependencies
// jQuery.event.move 1.2

// One of swipeleft, swiperight, swipeup or swipedown is triggered on
// moveend, when the move has covered a threshold ratio of the dimension
// of the target node, or has gone really fast. Threshold and velocity
// sensitivity changed with:
//
// jQuery.event.special.swipe.settings.threshold
// jQuery.event.special.swipe.settings.sensitivity

(function (module) {
	if (typeof define === 'function' && define.amd) {
		// AMD. Register as an anonymous module.
		define(['jquery'], module);
	} else {
		// Browser globals
		module(jQuery);
	}
})(function(jQuery, undefined){
	var add = jQuery.event.add,
	   
	    remove = jQuery.event.remove,

	    // Just sugar, so we can have arguments in the same order as
	    // add and remove.
	    trigger = function(node, type, data) {
	    	jQuery.event.trigger(type, data, node);
	    },

	    settings = {
	    	// Ratio of distance over target finger must travel to be
	    	// considered a swipe.
	    	threshold: 0.4,
	    	// Faster fingers can travel shorter distances to be considered
	    	// swipes. 'sensitivity' controls how much. Bigger is shorter.
	    	sensitivity: 6
	    };

	function moveend(e) {
		var w, h, event;

		w = e.target.offsetWidth;
		h = e.target.offsetHeight;

		// Copy over some useful properties from the move event
		event = {
			distX: e.distX,
			distY: e.distY,
			velocityX: e.velocityX,
			velocityY: e.velocityY,
			finger: e.finger
		};

		// Find out which of the four directions was swiped
		if (e.distX > e.distY) {
			if (e.distX > -e.distY) {
				if (e.distX/w > settings.threshold || e.velocityX * e.distX/w * settings.sensitivity > 1) {
					event.type = 'swiperight';
					trigger(e.currentTarget, event);
				}
			}
			else {
				if (-e.distY/h > settings.threshold || e.velocityY * e.distY/w * settings.sensitivity > 1) {
					event.type = 'swipeup';
					trigger(e.currentTarget, event);
				}
			}
		}
		else {
			if (e.distX > -e.distY) {
				if (e.distY/h > settings.threshold || e.velocityY * e.distY/w * settings.sensitivity > 1) {
					event.type = 'swipedown';
					trigger(e.currentTarget, event);
				}
			}
			else {
				if (-e.distX/w > settings.threshold || e.velocityX * e.distX/w * settings.sensitivity > 1) {
					event.type = 'swipeleft';
					trigger(e.currentTarget, event);
				}
			}
		}
	}

	function getData(node) {
		var data = jQuery.data(node, 'event_swipe');
		
		if (!data) {
			data = { count: 0 };
			jQuery.data(node, 'event_swipe', data);
		}
		
		return data;
	}

	jQuery.event.special.swipe =
	jQuery.event.special.swipeleft =
	jQuery.event.special.swiperight =
	jQuery.event.special.swipeup =
	jQuery.event.special.swipedown = {
		setup: function( data, namespaces, eventHandle ) {
			var data = getData(this);

			// If another swipe event is already setup, don't setup again.
			if (data.count++ > 0) { return; }

			add(this, 'moveend', moveend);

			return true;
		},

		teardown: function() {
			var data = getData(this);

			// If another swipe event is still setup, don't teardown.
			if (--data.count > 0) { return; }

			remove(this, 'moveend', moveend);

			return true;
		},

		settings: settings
	};
});

/**
 *   Unslider by @idiot and @damirfoy
 */

(function($, f) {
	var instances = [], removalObserver;
	function watchRemoval(instance) {
		if (!window.MutationObserver) return;
		if (!removalObserver) {
			removalObserver = new MutationObserver(function(records) {
				for (var i = 0; i < records.length; i++) {
					if (!records[i].removedNodes.length) continue;
					instances.slice().forEach(function(item) {
						if (!document.documentElement.contains(item.el[0])) item.destroy();
					});
					break;
				}
			});
			removalObserver.observe(document.documentElement, {childList: true, subtree: true});
		}
		instances.push(instance);
	}

	var Unslider = function() {
		//  Object clone
		var _ = this;

		//  Set some options
		_.o = {
			balanceheight: !f,
			speed: 500,   // animation speed, false for no transition (integer or boolean)
			delay: 3000,  // delay between slides, false for no autoplay (integer or boolean)
			init: 0,      // init delay, false for no delay (integer or boolean)
			pause: !f,    // pause on hover (boolean)
			loop: !f,     // infinitely looping (boolean)
			keys: f,      // keyboard shortcuts (boolean)
			dots: f,      // display ••••o• pagination (boolean)
			arrows: f,    // display prev/next arrows (boolean)
			prev: '<',    // text or html inside prev button (string)
			next: '>',    // same as for prev option
			fluid: f,     // is it a percentage width? (boolean)
			complete: f,  // invoke after animation (function with argument)
			items: '>ul', // slides container selector
			item: '>li'   // slidable items selector
		};

		_.init = function(el, o) {
			//  Check whether we're passing any options in to Unslider
			_.o = $.extend(_.o, o);

			_.el = el;
			_.ul = el.find(_.o.items);
			_.li = _.ul.find(_.o.item);
			var nodes = el.add(_.ul).add(_.li);
			_.restore = [];
			nodes.each(function() {
				var node = this;
				$.each(['style', 'tabindex', 'inert', 'aria-hidden'], function(i, name) {
					var original = node.getAttribute(name);
					_.restore.push(function() {
						if (original === null) node.removeAttribute(name);
						else node.setAttribute(name, original);
					});
				});
			});

			//  Cached vars
			var o = _.o,
				ul = _.ul,
				li = _.li,
				len = li.length;

			//  Current indeed
			_.i = 0;

			if (!len) return _;
			if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
				o.speed = 0;
				o.delay = false;
			}

			// The wrapper sets the requested width. Never freeze a measured pixel width.
			el.css({width: '100%', overflow: 'hidden'});
			ul.css({position: 'relative', left: 0, width: (len * 100) + '%'});
			li.css({'float': 'left', width: (100 / len) + '%'});
			watchRemoval(_);
			if (o.balanceheight) {
				ul.add(li).css('height', 'auto');
				_.resize = function() {
					if (_.destroyed || !el[0].offsetWidth) return;
					el.height(li.eq(_.i).outerHeight());
				};
				_.resize();
				if (window.ResizeObserver) {
					_.observer = new ResizeObserver(_.resize);
					li.each(function() { _.observer.observe(this); });
				} else {
					$(window).on('resize.unslider', _.resize);
				}
			}
			if (len < 2) return _;

			// Native play events do not bubble. Catch dynamically inserted players too.
			_.onMediaPlay = function(e) {
				if (!/^(VIDEO|AUDIO)$/.test(e.target.tagName)) return;
				if (_.li.eq(_.selected).has(e.target).length) _.stop();
				else e.target.pause();
			};
			el[0].addEventListener('play', _.onMediaPlay, true);

			// Pause while hovered. Keyboard focus or manual navigation stops autoplay.
			if (o.delay > 0) {
				if (o.pause) {
					el.on('mouseenter.unslider', function() {
						_.hovered = true;
						clearInterval(_.t);
					}).on('mouseleave.unslider', function() {
						_.hovered = false;
						if (!_.stopped) _.play();
					});
				}
				_.toggle = $('<button type="button" class="unslider-toggle"></button>').prependTo(el);
				_.toggle.on('click', function() {
					if (_.stopped) _.play();
					else _.stop();
				});
				updateToggle();
				el.on('focusin.unslider', function(e) {
					if (e.target !== _.toggle[0]) _.stop();
				});
				_.startTimer = setTimeout(function() {
					if (!_.stopped) _.play();
				}, o.init | 0);
			}

			// Do not intercept keys from forms, media, links or other sliders.
			if (o.keys) {
				el.attr('tabindex', '0').on('keydown.unslider', function(e) {
					if (e.target !== this || e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) return;
					if (e.which == 37) _.prev();
					else if (e.which == 39) _.next();
					else if (e.which == 27) _.stop();
					else return;
					e.preventDefault();
				});
			}

			//  Dot pagination
			o.dots && nav('dot');

			//  Arrows support
			o.arrows && nav('arrow');

			selectSlide(0);
			li.eq(0).find('video,audio').each(function() {
				if (!this.paused) _.stop();
			});

			//  Swipe support
			if ($.event.special['swipe'] || $.Event('swipe')) {
				el.on('swipeleft.unslider swiperight.unslider swipeLeft.unslider swipeRight.unslider', function(e) {
					e.type.toLowerCase() == 'swipeleft' ? _.next() : _.prev();
				});
			};

			return _;
		};

		//  Move Unslider to a slide index
		_.to = function(index, callback) {
			if (_.destroyed || _.li.length < 2) return;
			var o = _.o,
				el = _.el,
				ul = _.ul,
				li = _.li,
				target = li.eq(index);

			//  To slide or not to slide
			if ((!target.length || index < 0) && o.loop == f) return;

			//  Check if it's out of bounds
			if (!target.length) index = 0;
			if (index < 0) index = li.length - 1;
			target = li.eq(index);

			var speed = callback ? 5 : o.speed | 0, obj = {};
			if (o.balanceheight) obj.height = target.outerHeight();

			if (!ul.queue('fx').length) {
				selectSlide(index);
				el.animate(obj, speed) && ul.animate($.extend({left: '-' + index + '00%'}, obj), speed, function(data) {
					_.i = index;
				if (_.resize) _.resize();

					$.isFunction(o.complete) && !callback && o.complete(el);
				});
			};
		};

		//  Autoplay functionality
		_.play = function() {
			clearInterval(_.t);
			if (_.destroyed) return;
			_.stopped = false;
			updateToggle();
			if (_.hovered || _.li.length < 2 || !(_.o.delay > 0)) return;
			_.t = setInterval(function() {
				if (!document.documentElement.contains(_.el[0])) return _.destroy();
				_.to(_.i + 1);
			}, _.o.delay | 0);
		};

		//  Stop autoplay
		_.stop = function() {
			_.stopped = true;
			updateToggle();
			clearTimeout(_.startTimer);
			_.t = clearInterval(_.t);
			return _;
		};

		//  Move to previous/next slide
		_.next = function() {
			return _.stop().to(_.i + 1);
		};

		_.prev = function() {
			return _.stop().to(_.i - 1);
		};

		function updateToggle() {
			if (!_.toggle) return;
			var label = _.stopped ? (_.el.attr('data-play-label') || 'Play slideshow') : (_.el.attr('data-pause-label') || 'Pause slideshow');
			_.toggle.attr('aria-label', label).text(_.stopped ? '▶' : 'Ⅱ');
		}

		function pauseMedia(slides) {
			slides.find('video,audio').each(function() {
				if (!this.paused) this.pause();
			});
		}

		function selectSlide(index) {
			_.selected = index;
			pauseMedia(_.li.not(_.li.eq(index)));
			_.li.each(function(i) {
				if (i === index) $(this).removeAttr('inert aria-hidden');
				else $(this).attr({'inert': '', 'aria-hidden': 'true'});
			});
			if (_.dots) {
				_.dots.find('li').removeClass('active').eq(index).addClass('active');
				_.dots.find('button').removeAttr('aria-current').eq(index).attr('aria-current', 'true');
			}
		}

		_.destroy = function() {
			if (_.destroyed) return;
			_.destroyed = true;
			if (_.onMediaPlay) _.el[0].removeEventListener('play', _.onMediaPlay, true);
			pauseMedia(_.li);
			_.stop();
			if (_.observer) _.observer.disconnect();
			else if (_.resize) $(window).off('resize.unslider', _.resize);
			_.el.off('.unslider').stop(true, false);
			_.ul.stop(true, false);
			if (_.toggle) _.toggle.remove();
			if (_.dots) _.dots.remove();
			if (_.arrows) _.arrows.remove();
			_.el.removeClass('has-dots has-arrows').removeData(_.key).removeData('key');
			$.each(_.restore, function(i, restore) { restore(); });
			var pos = instances.indexOf(_);
			if (pos !== -1) instances.splice(pos, 1);
			if (!instances.length && removalObserver) {
				removalObserver.disconnect();
				removalObserver = null;
			}
		};

		function nav(name) {
			if (name == 'dot') {
				var label = _.el.attr('data-slide-label') || 'Slide';
				_.dots = $('<ol class="dots"></ol>').appendTo(_.el.addClass('has-dots'));
				_.li.each(function(index) {
					var item = $('<li class="dot"></li>').appendTo(_.dots);
					$('<button type="button"></button>').text(index + 1)
						.attr('aria-label', label + ' ' + (index + 1))
						.on('click', function() { _.stop().to(index); }).appendTo(item);
				});
			} else {
				_.arrows = $('<div class="arrows"></div>').appendTo(_.el.addClass('has-arrows'));
				$('<button type="button" class="arrow prev"></button>').html(_.o.prev).on('click', _.prev).appendTo(_.arrows);
				$('<button type="button" class="arrow next"></button>').html(_.o.next).on('click', _.next).appendTo(_.arrows);
			}
		}
	};

	//  Create a jQuery plugin
	$.fn.unslider = function(o) {
		var len = this.length;

		//  Enable multiple-slider support
		return this.each(function(index) {
			var me = $(this), previousKey = me.data('key');
			var previous = previousKey && me.data(previousKey);
			if (previous && previous.el && previous.el[0] === this && previous.destroy) previous.destroy();
			if (o === 'destroy') return;
			var key = 'unslider' + (len > 1 ? '-' + (++index) : '');
			var instance = new Unslider();
			instance.key = key;
			instance.init(me, o);
			me.data(key, instance).data('key', key);
		});
	};
})(jQuery, false);
