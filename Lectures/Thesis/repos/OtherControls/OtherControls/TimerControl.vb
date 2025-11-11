Public Class TimerControl
    Private Sub TimerControl_Load(sender As Object, e As EventArgs) Handles MyBase.Load
        TimerControl1.Enabled = True
        TimerControl1.Interval = 1000
    End Sub
    Private Sub Timer1_Tick(sender As Object, e As EventArgs) Handles TimerControl1.Tick
        LabelTimeDisplay.Text = TimeOfDay.ToString("hh:mm:ss tt")
    End Sub
End Class