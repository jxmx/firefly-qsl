<footer class="ff-footer py-2">
	<div class="container">
		<div class="row ff-footerbar">
			<div class="col-6">
				<p>Powered by Firefly QSL (formerly SmoothQSL)<br>by Jason McCormick <span class="pw-mono">N8EI</span> &middot;
				<a href="https://github.com/jxmx/firefly-qsl">GitHub</a></p>
			</div>
			<div class="col-6 text-end">
			<p>This page load
<?php
if(random_int(1,4) > 3){
	include("qslmaint.php");
	print("ran");
} else {
	print("did not run");
}
?>
			maintenance.</p>
			</div>
		</div>
	</div>
</footer>

</div> <!-- closes ff-wrapper -->
<script src="js/bootstrap.bundle.min.js"></script>
<script src="js/fireflyqsl.js"></script>
<?php
	if( isset($ff_additional_scripts) ){
		print($ff_additional_scripts);
	}
?>
</body>
</html>
