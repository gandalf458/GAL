/**
 * JS for the GAL playground page assembler.php
 */

// Disable Run when pressed
(function () {
  var form = document.getElementById("form"),
      btn = document.getElementById("runBtn");

  form.addEventListener("submit", function () {
    btn.disabled = true;
    btn.textContent = "Running...";
  });

  // Restore the button if the user comes back via the Back button (bfcache)
  window.addEventListener("pageshow", function (e) {
    if (e.persisted) {
      btn.disabled = false;
      btn.textContent = "Run";
    }
  });

  // Ctrl+Enter (Cmd+Enter on a Mac) runs the program, reusing the mouse path
  document.addEventListener("keydown", function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key === "Enter" && !btn.disabled) {
      e.preventDefault();
      btn.click();
    }
  });
})();

// The bell: a short beep, plus a brief flash of the output box. The flash
// matters because browsers may refuse to play sound until the user has
// interacted with the page, and some people have their sound off.
var Bell = (function () {
  var ctx = null, timer = null;

  var flash = function () {
    var el = document.getElementById("output");
    if (el === null) {
      return;
    }
    el.style.filter = "invert(1)";
    clearTimeout(timer);
    timer = setTimeout(function () { el.style.filter = ""; }, 250);
  };

  var beep = function (delay) {
    var AC = window.AudioContext || window.webkitAudioContext;
    if (!AC) {
      return;
    }
    try {
      ctx = ctx || new AC();
      if (ctx.state === "suspended") {
        ctx.resume();
      }
      var t = ctx.currentTime + delay,
          osc = ctx.createOscillator(),
          gain = ctx.createGain();
      osc.frequency.value = 880;
      gain.gain.setValueAtTime(0.2, t);
      gain.gain.exponentialRampToValueAtTime(0.001, t + 0.2);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start(t);
      osc.stop(t + 0.2);
    } catch (e) {
      // no sound available: the flash will have to do
    }
  };

  return {
    // Ring n times, spaced out so a run of 7s is audible as separate beeps (capped)
    ring: function (n) {
      if (n > 0) {
        flash();
      }
      for (var i = 0; i < Math.min(n, 5); i++) {
        beep(i * 0.25);
      }
    },
    // Remove bells from some text, ringing for each one
    strip: function (text) {
      var n = text.split("\x07").length - 1;
      Bell.ring(n);
      return text.replace(/\x07/g, "");
    }
  };
})();

// Single-step replay: a run leaves its trace in the page as JSON; this walks
// it, one instruction per press, and relights the panel as it goes.
(function () {
  var el = document.getElementById("trace");
  if (el === null) {
    return;  // no run recorded (plain GET, or a cap violation): nothing to step through
  }
  var trace = JSON.parse(el.textContent),
      steps = trace.steps,
      chunks = trace.output,
      cells = trace.cells,
      total = trace.total;

  var accPanel = document.getElementById("accPanel"),
      pcPanel = document.getElementById("pcPanel"),
      haltPanel = document.getElementById("haltPanel"),
      output = document.getElementById("output"),
      memdump = document.getElementById("memdump"),
      errorBox = document.getElementById("errorBox"),
      emptyOut = document.getElementById("emptyOut");

  // Update a panel in place: relight its lamps and rewrite its decimal value,
  // leaving the tooltip exactly as the server wrote it. Negative values show
  // their two's-complement low bits, matching the PHP lamps() (the JS twin).
  var setPanel = function (panel, value, bits) {
    var lamp = panel.querySelectorAll(".lamp"),
        bin = (((value % (1 << bits)) + (1 << bits)) % (1 << bits)).toString(2),
        i, node;
    while (bin.length < bits) {
      bin = "0" + bin;
    }
    for (i = 0; i < lamp.length; i++) {
      lamp[i].className = "lamp" + (bin.charAt(i) === "1" ? " on" : "");
    }
    // The decimal value is the last bare text node inside the tooltip
    for (i = panel.firstChild.childNodes.length - 1; i >= 0; i--) {
      node = panel.firstChild.childNodes[i];
      if (node.nodeType === 3) {
        node.nodeValue = " " + value;
        return;
      }
    }
  };

  // The HALT lamp: "" dark, "on amber" halted, "on red" program error
  var setHalt = function (state) {
    haltPanel.querySelector(".lamp").className = "lamp" + (state === "" ? "" : " " + state);
  };

  // Redraw the data cells (the dump area exists only when the box was ticked)
  var showCells = function () {
    if (memdump === null) {
      return;
    }
    var text = "";
    for (var name in cells) {
      text += " " + name + " = " + cells[name] + "\n";
    }
    memdump.textContent = text;
  };

  // Rewind to the moment the program was loaded: blank the output, hide the
  // error, reset the panel. The server rendered the run's final state; the
  // replay starts from the beginning.
  var rewind = function () {
    setPanel(accPanel, 0, 16);
    setPanel(pcPanel, 0, 8);
    setHalt("");
    if (output !== null) {
      output.value = "";
    }
    if (errorBox !== null) {
      errorBox.style.display = "none";
    }
    if (emptyOut !== null) {
      emptyOut.style.display = "none";
    }
    showCells();
  };

  // The controls live here, not in the PHP: a page without a trace never sees
  // them. Step sits beside Run (type="button" so it never submits the form),
  // and the readout sits beside Step.
  var runBtn = document.getElementById("runBtn"),
      btn = document.createElement("button"),
      readout = document.createElement("span"),
      pos = 0;  // steps replayed so far
  btn.type = "button";
  btn.id = "stepBtn";
  btn.textContent = "Step";
  btn.title = "Single step through the program";
  readout.id = "stepReadout";
  runBtn.parentNode.insertBefore(btn, runBtn.nextSibling);
  runBtn.parentNode.insertBefore(readout, btn.nextSibling);

  var say = function (text) {
    readout.textContent = text;
  };

  // Catch up with the page the server rendered: the replay has ended where the
  // run ended, so what is on screen now is exactly what a plain Run shows.
  var finish = function () {
    if (trace.error === null) {
      setHalt("on amber");
      say("halted after " + total + " steps");
    } else {
      setHalt("on red");
      say("failed: " + trace.error);
    }
    if (errorBox !== null) {
      errorBox.style.display = "";
    }
    if (emptyOut !== null) {
      emptyOut.style.display = "";
    }
    if (output !== null) {
      output.value = output.value.replace(/\n+$/, "");  // the server trims trailing newlines
    }
    btn.disabled = true;
  };

  var step = function () {
    if (pos >= steps.length) {
      return;
    }
    if (pos === 0) {
      rewind();  // the page shows the run's result until the replay begins
    }
    var s = steps[pos];  // [line, op, arg, acc, pc, failed, write]
    // Output printed while this instruction ran appears now
    if (output !== null) {
      for (var i = 0; i < chunks.length; i++) {
        if (chunks[i][0] === pos) {
          output.value += Bell.strip(chunks[i][1]);
        }
      }
    }
    setPanel(accPanel, s[3], 16);
    setPanel(pcPanel, s[4], 8);
    if (s[6]) {  // the instruction wrote a cell: [name, value]
      cells[s[6][0]] = s[6][1];
      showCells();
    }
    pos++;
    if (pos === total) {
      finish();
    } else if (pos === steps.length) {
      // The recording hit MAX_TRACE_STEPS; the run carried on without us
      btn.disabled = true;
      say("trace truncated at " + steps.length + " steps; the run continued");
      if (errorBox !== null && trace.error !== null) {
        errorBox.style.display = "";
      }
    } else {
      say("step " + pos + " of " + total + ": line " + s[0] + ", " + s[1] + (s[2] === "" ? "" : " " + s[2]));
    }
  };

  btn.addEventListener("click", step);
  document.addEventListener("keydown", function (e) {
    if (e.key === "F10") {
      e.preventDefault();  // F10 is ours now: it would otherwise open the browser menu
      step();
    }
  });

  // Like Run: a trip away and back (bfcache) must not leave Step dead
  window.addEventListener("pageshow", function (e) {
    if (e.persisted) {
      btn.disabled = pos >= steps.length;
    }
  });

  // The page shows the run's result exactly as the server rendered it; the
  // first Step rewinds and walks the trace from the beginning.
  if (total === 0) {
    finish();  // a program with no instructions: nothing to step through
  } else {
    say(total + " steps recorded: press Step or F10 to replay it");
  }
  var bells = 0;
  for (var i = 0; i < chunks.length; i++) {
    bells += chunks[i][1].split("\x07").length - 1;
  }
  Bell.ring(bells);
})();
