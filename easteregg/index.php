<!DOCTYPE html>
<?php
$titlesex = "I <3 KETAMINE";
?>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="sex.css" rel="stylesheet">
  <title>
    <?php echo ($titlesex); ?>
  </title>
  <script src="https://cdn.jsdelivr.net/npm/three@0.115.0/build/three.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/three@0.115.0/examples/js/postprocessing/EffectComposer.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/three@0.115.0/examples/js/postprocessing/RenderPass.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/three@0.115.0/examples/js/postprocessing/ShaderPass.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/three@0.115.0/examples/js/shaders/CopyShader.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/three@0.115.0/examples/js/shaders/LuminosityHighPassShader.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/three@0.115.0/examples/js/postprocessing/UnrealBloomPass.js"></script>

</head>

<body>

  <div id="overlay">
    <ul>
      <li>
        <button class="btn" id="btnA" type="button">
          Click Me
        </button>
      </li>
      <li>
        <input type="file" id="upload" hidden />
      </li>
    </ul>
  </div>
  <script src="lick.js"></script>
</body>

</html>